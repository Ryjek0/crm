<?php
namespace App\Security;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class ReportsVoter extends Voter
{
    const VIEW = 'reportView';
    const EDIT = 'reportEdit';

    public function __construct(private readonly Security $security)
    {
    }
    protected function supports(string $attribute, mixed $subject): bool
    {
        if (!in_array($attribute, [self::VIEW, self::EDIT])) {
            return false;
        }
        return true;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        return match ($attribute) {
            self::EDIT => $this->canEdit(),
            self::VIEW => $this->canView(),
        };
    }

    private function canEdit(): bool
    {
        if ($this->canAll()){
            return true;
        }
        return $this->security->isGranted("ROLE_REPORT_EDIT");
    }
    private function canView(): bool
    {
        if ($this->canEdit()) {
            return true;
        }
        return $this->security->isGranted("ROLE_REPORT_VIEW");
    }

    private function canAll() : bool
    {
        return $this->security->isGranted('ROLE_ACCESS_ALL');
    }
}