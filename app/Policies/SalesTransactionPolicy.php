<?php

namespace App\Policies;

use App\Models\SalesTransaction;
use App\Models\User;
use App\Support\RoleChecks;
use Illuminate\Auth\Access\Response;

class SalesTransactionPolicy
{
    use RoleChecks;

    private const LOCKED_MESSAGE = 'Transaksi sudah divalidasi sehingga tidak dapat diubah atau dihapus.';

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, SalesTransaction $transaction): bool
    {
        return $this->isViewer($user) || $transaction->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $this->isSales($user);
    }

    public function update(User $user, SalesTransaction $transaction): Response
    {
        return $this->ownUnvalidated($user, $transaction);
    }

    public function delete(User $user, SalesTransaction $transaction): Response
    {
        return $this->ownUnvalidated($user, $transaction);
    }

    /** Memvalidasi (menyetujui/menolak) transaksi yang diinput Sales. */
    public function validate(User $user): bool
    {
        return $this->isManager($user);
    }

    /** Sales hanya mengubah transaksinya sendiri selama belum divalidasi. */
    private function ownUnvalidated(User $user, SalesTransaction $transaction): Response
    {
        if (! $this->isSales($user) || $transaction->user_id !== $user->id) {
            return Response::deny();
        }

        return $transaction->isValidated()
            ? Response::deny(self::LOCKED_MESSAGE)
            : Response::allow();
    }
}
