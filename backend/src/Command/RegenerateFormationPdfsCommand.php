<?php

namespace App\Command;

use App\Repository\FormationRepository;
use App\Service\PdfGeneratorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:regenerate-formation-pdfs',
    description: 'Régénère les fiches formation PDF dont le fichier est manquant.',
)]
class RegenerateFormationPdfsCommand extends Command
{
    public function __construct(
        private FormationRepository $formationRepository,
        private PdfGeneratorService $pdfGenerator,
        private EntityManagerInterface $entityManager,
        private string $uploadsDirectory,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $formations = $this->formationRepository->findAll();

        $regenerated = 0;
        $skipped = 0;

        foreach ($formations as $formation) {
            $filename = $formation->getTrainingProgramFile();

            if ($filename && file_exists($this->uploadsDirectory . '/' . $filename)) {
                $skipped++;
                continue;
            }

            $newFilename = $this->pdfGenerator->generateFormationFile($formation);
            $formation->setTrainingProgramFile($newFilename);
            $regenerated++;

            $io->text(sprintf(
                '[%d] "%s" → %s',
                $formation->getId(),
                $formation->getName(),
                $newFilename
            ));
        }

        $this->entityManager->flush();

        $io->success(sprintf('%d PDF(s) régénéré(s), %d déjà présent(s).', $regenerated, $skipped));

        return Command::SUCCESS;
    }
}
