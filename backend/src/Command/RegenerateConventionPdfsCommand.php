<?php

namespace App\Command;

use App\Repository\ConventionRepository;
use App\Service\PdfGeneratorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:regenerate-convention-pdfs',
    description: 'Régénère les conventions PDF dont le fichier est manquant.',
)]
class RegenerateConventionPdfsCommand extends Command
{
    public function __construct(
        private ConventionRepository $conventionRepository,
        private PdfGeneratorService $pdfGenerator,
        private EntityManagerInterface $entityManager,
        private string $uploadsDirectory,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $conventions = $this->conventionRepository->findAll();

        $regenerated = 0;
        $skipped = 0;
        $errors = 0;

        foreach ($conventions as $convention) {
            $filename = $convention->getConventionFile();

            if ($filename && file_exists($this->uploadsDirectory . '/' . $filename)) {
                $skipped++;
                continue;
            }

            $client = $convention->getClientId();
            $formation = $convention->getTrainingProgramId();

            if (!$client || !$formation) {
                $io->warning(sprintf('[%d] Convention ignorée : client ou formation manquant.', $convention->getId()));
                $errors++;
                continue;
            }

            $newFilename = $this->pdfGenerator->generateConventionFile($convention, $client, $formation);
            $convention->setConventionFile($newFilename);
            $regenerated++;

            $io->text(sprintf(
                '[%d] "%s / %s" → %s',
                $convention->getId(),
                $client->getName(),
                $formation->getName(),
                $newFilename
            ));
        }

        $this->entityManager->flush();

        $io->success(sprintf('%d PDF(s) régénéré(s), %d déjà présent(s), %d ignoré(s).', $regenerated, $skipped, $errors));

        return Command::SUCCESS;
    }
}
