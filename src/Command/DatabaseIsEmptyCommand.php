<?php

namespace App\Command;

use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Utilisée par le démarrage Docker : ne charge les données de démo que si la base n'a jamais été remplie.
 * Code de sortie 0 si aucun compte n'existe, 1 sinon.
 */
#[AsCommand(name: 'app:database:is-empty', description: 'Indique (code de sortie 0) si la base ne contient encore aucun compte.')]
final class DatabaseIsEmptyCommand extends Command
{
    public function __construct(private readonly UserRepository $users)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return 0 === $this->users->count([]) ? Command::SUCCESS : Command::FAILURE;
    }
}
