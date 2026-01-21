<?php
namespace App\Controller;

use App\Entity\Workshop;
use App\Repository\WorkshopRepository;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/contact/bulk', name: 'public_contact_bulk_')]
final class ContactBulkController extends AbstractController
{
    public function __construct(
        private WorkshopRepository $workshops,
        private MailerInterface $mailer,
        private RateLimiterFactory $contactLimiter, // services.yaml: bind auf limiter.contact_public
    ) {}

    /**
     * Schritt 1: Start – Umkreissuche + Statusfilter, Empfänger auswählen
     */
    #[Route('/start', name: 'start', methods: ['GET','POST'])]
    public function start(Request $request): Response
    {
        // Optionaler Ausgangspunkt (z.B. von einer Werkstatt-Detailseite)
        $fromId = (int) $request->query->get('from', 0);
        $prefill = null;
        if ($fromId) {
            $prefill = $this->workshops->find($fromId);
        }

        // Ajax-Suche (nutzt deine bereits vorhandene Near-API)
        if ($request->isXmlHttpRequest()) {
            $lat = (float) $request->query->get('lat', 0);
            $lng = (float) $request->query->get('lng', 0);
            $radius = (int) $request->query->get('radius', 10);
            $statusCsv = (string) $request->query->get('status', '');
            $status = array_values(array_filter(array_map('trim', explode(',', $statusCsv))));
            // Reuse: Repository-Variante – oder call die /api/workshops/near via fetch im Frontend
            $items = $this->workshops->findAll(); // Dummy – Frontend ruft ohnehin die API
            return $this->json(['items' => $items]);
        }

        return $this->render('public/bulk_contact_start.html.twig', [
            'from' => $prefill,
        ]);
    }

    /**
     * Schritt 2: Nachricht verfassen und an die zuvor gewählten IDs senden
     */
    #[Route('/compose', name: 'compose', methods: ['POST'])]
    public function compose(Request $request): Response
    {
        $ids = $request->request->all('ids'); // array von Workshop-IDs
        if (!$ids) {
            $this->addFlash('error', 'Bitte mindestens eine Werkstatt auswählen.');
            return $this->redirectToRoute('public_contact_bulk_start');
        }

        $targets = $this->workshops->createQueryBuilder('w')
            ->andWhere('w.id IN (:ids)')
            ->andWhere('w.isPublished = 1')
            ->setParameter('ids', $ids)
            ->getQuery()->getResult();

        if ($request->request->has('confirm')) {
            // Rate-Limit je IP
            $ip = $request->getClientIp() ?? 'anon';
            $limit = $this->contactLimiter->create($ip)->consume(1);
            if (!$limit->isAccepted()) {
                return $this->render('public/contact_rate_limited.html.twig', [
                    'retryAfter' => $limit->getRetryAfter(),
                ], new Response('', 429));
            }

            $name  = trim((string) $request->request->get('name'));
            $email = trim((string) $request->request->get('email'));
            $msg   = trim((string) $request->request->get('message', ''));

            /** @var UploadedFile[] $files */
            $files = $request->files->all('attachments');

            foreach ($targets as $w) {
                /** @var Workshop $w */

                $to = $w->getContactEmail() ?: 'admin@example.test';

                $emailObj = (new TemplatedEmail())
                    ->from($email ?: 'noreply@example.test')
                    ->to($to)
                    ->subject(sprintf('[Werkstatt-VZ] Anfrage an %s', $w->getName()))
                    ->htmlTemplate('emails/contact_request.html.twig')
                    ->context([
                        'w'      => $w,
                        'name'   => $name,
                        'email'  => $email,
                        'message'=> $msg,
                    ]);

                foreach ($files as $f) {
                    if ($f instanceof UploadedFile && $f->isValid()) {
                        $emailObj->attachFromPath($f->getPathname(), $f->getClientOriginalName(), $f->getMimeType());
                    }
                }

                $this->mailer->send($emailObj);
            }

            $this->addFlash('success', sprintf('Nachricht an %d Werkstätten gesendet.', count($targets)));
            return $this->redirectToRoute('public_home');
        }

        return $this->render('public/bulk_compose.html.twig', [
            'targets' => $targets,
            'ids'     => array_map(fn(Workshop $w) => $w->getId(), $targets),
        ]);
    }
}
