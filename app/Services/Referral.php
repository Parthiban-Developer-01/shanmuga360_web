<?php

namespace App\Services;

use App\Models\ClientPreference;
use App\Models\Order;
use App\Models\User;

final class Referral
{
    protected \App\Models\UserRefferal $referral;

    /**
     * Creates a new referral instance if an array is provided, else uses the provided model
     *
     * @param \App\Models\UserReferral|array $userRefferal
     */
    public function __construct(mixed $userRefferal = null)
    {
        $this->referral = is_array($userRefferal)
            ? \App\Models\UserRefferal::create($userRefferal)
            : $userRefferal;
    }

    public static function find(string $refferalCode, array $columns = ['*'], array $with = [])
    {
        if ($model = \App\Models\UserRefferal::where('refferal_code', $refferalCode)->with($with)->first($columns)) {
            return new static($model);
        }

        return null;
    }

    public function getReferral()
    {
        return $this->referral;
    }

    public function redeem(?int $user = null)
    {
        $wallet = optional($refferer = $this->referral->refferer)->wallet;
        $hasCompletedOrders = $wallet ? Order::whereHas('vendors', fn ($q) => $q->where('order_status_option_id', 6))
            ->whereRaw('NOT EXISTS (SELECT id FROM order_return_requests WHERE order_return_requests.order_id = orders.id)')
            ->where('user_id', optional($refferer)->id)
            ->exists() : false;

        if (is_null($wallet) || !$hasCompletedOrders) {
            return false;
        }

        [   'reffered_by_amount' => $reffered_by_amount,
            'reffered_to_amount' => $reffered_to_amount,
        ] = ClientPreference::first(['reffered_by_amount', 'reffered_to_amount'])->attributesToArray();

        if (is_null($reffered_by_amount) || is_null($reffered_to_amount)) {
            return false;
        }

        $users = User::with('wallet')->whereHas(
            'referral',
            fn ($q) => $q->where('reffered_by', $this->referral->refferal_code)->where('reedemed', false)
        );

        if (! is_null($user)) {
            $users->where('id', $user);
        }

        $users->get()->each(function (User $user) use ($wallet, $reffered_by_amount, $reffered_to_amount, $refferer) {
            $user->wallet->depositFloat(
                $reffered_to_amount,
                [sprintf('You used refferal code of <b>%s<b>', $refferer->name)]
            );

            $wallet->depositFloat(
                $reffered_by_amount,
                [sprintf('Your refferal code was used by <b>%s</b>', $user->name)]
            );

            $user->refferal()->rawUpdate([ 'redeemed' => true ]);
        });
    }

    public function appraise()
    {
        return optional(static::find($this->referral->reffered_by))
            ->redeem($this->referral->user_id);
    }
}
