<?php

namespace App\Service;

use App\Entity\Client;
use App\Entity\Convention;
use App\Entity\Formation;
use Dompdf\Dompdf;
use Dompdf\Options;
use Twig\Environment;

class PdfGeneratorService
{
    public function __construct(
        private Environment $twig,
        private string $uploadsDirectory,
    ) {}

    public function generateFormationFile(Formation $formation): string
    {
        $trainerName = $formation->getTrainer()
            ? $formation->getTrainer()->getFirstname() . ' ' . $formation->getTrainer()->getLastname()
            : 'Non assigné';

        $html = $this->twig->render('pdf/fiche_formation.html.twig', [
            'formation'   => $formation,
            'trainerName' => $trainerName,
        ]);

        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $formation->getName() ?? '');
        $filename = 'fiche_formation_' . $safeName . bin2hex(random_bytes(16)) . '.pdf';

        $this->renderPdf($html, $filename);

        return $filename;
    }

    public function generateConventionFile(Convention $convention, Client $client, Formation $formation): string
    {
        $trainer = $formation->getTrainer();
        $trainerName = $trainer
            ? $trainer->getFirstname() . ' ' . $trainer->getLastname()
            : 'Non assigné';

        $html = $this->twig->render('pdf/convention.html.twig', [
            'convention'  => $convention,
            'client'      => $client,
            'formation'   => $formation,
            'trainerName' => $trainerName,
        ]);

        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $client->getName() ?? '');
        $filename = 'convention_' . $safeName . '_' . bin2hex(random_bytes(16)) . '.pdf';
        $this->renderPdf($html, $filename);

        return $filename;
    }

    private function renderPdf(string $html, string $filename): void
    {
        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $options->set('isJavascriptEnabled', false);
        $dompdf = new Dompdf($options);

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        file_put_contents($this->uploadsDirectory . '/' . $filename, $dompdf->output());
    }
}
