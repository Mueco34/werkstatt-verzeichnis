<?php
namespace App\Controller;

use App\Entity\Workshop;
use App\Form\ContactMessageType;
use App\Repository\WorkshopRepository;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/contact', name: 'public_contact_')]
final class ContactController extends AbstractController
{
    public function __construct(
        private WorkshopRepository $workshops,
        private MailerInterface $mailer,
        #[Autowire(service: 'limiter.contact_public')]
        private RateLimiterFactory $contactLimiter,
    ) {}

    #[Route('/start/{id<\d+>}', name: 'start', methods: ['GET','POST'])]
    public function start(int $id, Request $request): Response
    {
        /** @var Workshop|null $w */
        $w = $this->workshops->find($id);
        if (!$w || !$w->isPublished()) {
            return $this->render('public/contact_not_found.html.twig', status: 404);
        }

        // Limiter
        $limit = $this->contactLimiter
            ->create($request->getClientIp() ?? 'anon')
            ->consume(1);

        if (!$limit->isAccepted()) {
            return $this->render('public/contact_rate_limited.html.twig', [
                'w' => $w,
                'retryAfter' => $limit->getRetryAfter(),
            ], new Response('', 429));
        }

        $form = $this->createForm(ContactMessageType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var array{name:string,email:string,message:string} $payload */
            $payload = $form->getData() ?? [];

            /** @var UploadedFile[]|UploadedFile|null $files */
            $files = $form->get('attachments')->getData();
            if ($files instanceof UploadedFile) $files = [$files];
            $files = is_array($files) ? $files : [];

            // Ziel-Werkstätten: entweder nur $w oder Multi-Send über selected_ids
            $targets = [$w];
            $idsCsv = trim((string)$request->request->get('selected_ids', ''));
            if ($idsCsv !== '') {
                $ids = array_values(array_filter(array_map('intval', explode(',', $idsCsv))));
                if ($ids) {
                    $targets = $this->workshops->findBy(['id' => $ids, 'isPublished' => true]);
                    if (!$targets) $targets = [$w];
                }
            }

            foreach ($targets as $tw) {
                $mail = (new TemplatedEmail())
                    ->from(new Address('noreply@example.test', 'Werkstatt-VZ'))
                    ->to(new Address('admin@example.test', 'Werkstatt-VZ Admin')) // ggf. $tw->getContactEmail()
                    ->subject(sprintf('[Kontakt] %s → %s (#%d)', $payload['name'] ?? 'Unbekannt', $tw->getName(), $tw->getId()))
                    ->htmlTemplate('emails/contact_request.html.twig')
                    ->context([
                        'w'       => $tw,
                        'payload' => $payload,
                        'ip'      => $request->getClientIp(),
                    ]);

                foreach ($files as $file) {
                    if ($file instanceof UploadedFile) {
                        $mail->attachFromPath(
                            $file->getPathname(),
                            $file->getClientOriginalName(),
                            $file->getMimeType() ?: 'application/octet-stream'
                        );
                    }
                }
                $this->mailer->send($mail);
            }

            $this->addFlash('success', $idsCsv !== '' ? 'Anfrage an mehrere Werkstätten versendet.' : 'Anfrage versendet.');
            return $this->redirectToRoute('public_contact_thanks', ['id' => $w->getId()]);
        }

        return $this->render('public/contact_start.html.twig', [
            'w'    => $w,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/thanks/{id<\d+>}', name: 'thanks', methods: ['GET'])]
    public function thanks(int $id): Response
    {
        $w = $this->workshops->find($id);
        return $this->render('public/contact_thanks.html.twig', ['w' => $w]);
    }
}
