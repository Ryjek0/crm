<?php
namespace App\Security;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class SchedulesVoter extends Voter
{
    const VIEW = "scheduleView";
    const EDIT = "scheduleEdit";

    public function __construct(readonly private Security $security)
    {
    }
    protected function supports(string $attribute, mixed $subject): bool
    {
        if (!in_array($attribute, [self::VIEW, self::EDIT])) {
            return false;
        }
        return true;    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        return match ($attribute) {
            self::VIEW => $this->canView(),
            self::EDIT => $this->canEdit()
        };
    }

    private function canView(): bool
    {
        if ($this->canAll()) {
            return true;
        }
        return $this->security->isGranted('ROLE_SCHEDULE_VIEW');
    }
    private function canEdit(): bool
    {
        if ($this->canAll()) {
            return true;
        }
        return $this->canView();
    }
    private function canAll(): bool
    {
        return $this->security->isGranted('ROLE_ACCESS_ALL');
    }
}