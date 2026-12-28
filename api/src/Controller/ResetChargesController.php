<?php

namespace App\Controller;

use App\Entity\Charge;
use App\Repository\ChargeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Bundle\SecurityBundle\Security;

#[AsController]
class ResetChargesController extends AbstractController
{
    public function __construct(
        protected ChargeRepository $repo,
        private readonly Security $security,
    ) {}

    public function __invoke(): Response
    {
        $this->repo->resetByUser($this->security->getUser());

        return new Response();
    }
}
