<?php

declare(strict_types=1);

namespace App\Member\Controller;

use App\Identity\Entity\User;
use App\Member\Dto\CreateMemberRequest;
use App\Member\Dto\MemberListQuery;
use App\Member\Dto\MemberResponse;
use App\Member\Dto\UpdateMemberRequest;
use App\Member\Entity\MemberProfile;
use App\Member\Security\MemberVoter;
use App\Member\Service\MemberService;
use App\Shared\Api\ApiResponse;
use App\Shared\Api\PaginatedResult;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;

#[Route('/api/v1/members')]
final class MemberController extends AbstractController
{
    public function __construct(
        private readonly MemberService $memberService,
    ) {
    }

    #[Route('', name: 'api_members_list', methods: ['GET'])]
    public function list(
        #[CurrentUser] User $coach,
        #[MapQueryString] MemberListQuery $query = new MemberListQuery(),
    ): JsonResponse {
        [$members, $total] = $this->memberService->list($coach, $query);

        $items = array_map(
            static fn (MemberProfile $member): MemberResponse => MemberResponse::fromEntity($member),
            $members,
        );

        return ApiResponse::list(new PaginatedResult($items, $query->page, $query->perPage, $total));
    }

    #[Route('', name: 'api_members_create', methods: ['POST'])]
    public function create(
        #[CurrentUser] User $coach,
        #[MapRequestPayload] CreateMemberRequest $dto,
    ): JsonResponse {
        $member = $this->memberService->create($coach, $dto);

        return ApiResponse::item(MemberResponse::fromEntity($member), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_members_show', methods: ['GET'])]
    public function show(#[CurrentUser] User $coach, Uuid $id): JsonResponse
    {
        $member = $this->memberService->getOwned($id, $coach);
        $this->denyAccessUnlessGranted(MemberVoter::VIEW, $member);

        return ApiResponse::item(MemberResponse::fromEntity($member));
    }

    #[Route('/{id}', name: 'api_members_update', methods: ['PATCH'])]
    public function update(
        #[CurrentUser] User $coach,
        Uuid $id,
        #[MapRequestPayload] UpdateMemberRequest $dto,
    ): JsonResponse {
        $member = $this->memberService->getOwned($id, $coach);
        $this->denyAccessUnlessGranted(MemberVoter::EDIT, $member);

        return ApiResponse::item(MemberResponse::fromEntity($this->memberService->update($member, $dto)));
    }

    #[Route('/{id}/deactivate', name: 'api_members_deactivate', methods: ['POST'])]
    public function deactivate(#[CurrentUser] User $coach, Uuid $id): JsonResponse
    {
        $member = $this->memberService->getOwned($id, $coach);
        $this->denyAccessUnlessGranted(MemberVoter::EDIT, $member);

        return ApiResponse::item(MemberResponse::fromEntity($this->memberService->deactivate($member)));
    }

    #[Route('/{id}/activate', name: 'api_members_activate', methods: ['POST'])]
    public function activate(#[CurrentUser] User $coach, Uuid $id): JsonResponse
    {
        $member = $this->memberService->getOwned($id, $coach);
        $this->denyAccessUnlessGranted(MemberVoter::EDIT, $member);

        return ApiResponse::item(MemberResponse::fromEntity($this->memberService->activate($member)));
    }
}