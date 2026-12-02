<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Ingredient;
use App\Service\AllergenSyncService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:sync-allergens', description: 'Sync ingredient allergens from Open Food Facts and refresh dish tri-state.')]
final class SyncAllergensCommand extends Command
{
    public function __construct(
        private AllergenSyncService $sync,
        private EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('barcode', null, InputOption::VALUE_REQUIRED, 'Sync a single barcode instead of everything');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $barcode = $input->getOption('barcode');

        if (null !== $barcode) {
            $ingredient = $this->em->getRepository(Ingredient::class)->findOneBy(['barcode' => $barcode]);
            if (null === $ingredient) {
                $io->error(sprintf('No ingredient with barcode "%s".', $barcode));

                return Command::FAILURE;
            }
            $outcome = $this->sync->syncIngredient($ingredient);
            $this->em->flush();
            $io->writeln(sprintf('%s → %s', $ingredient->getName(), $outcome));

            return Command::SUCCESS;
        }

        $summary = $this->sync->syncAll();
        $io->success(sprintf(
            'Allergens synced: %d resolved, %d missing, %d errors, %d without barcode.',
            $summary['resolved'], $summary['missing'], $summary['errors'], $summary['skipped'],
        ));

        return Command::SUCCESS;
    }
}
