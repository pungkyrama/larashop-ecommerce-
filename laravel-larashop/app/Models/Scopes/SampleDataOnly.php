<?php

namespace App\Models\Scopes;

use App\Models\OrderReturn;
use App\Models\PaymentAttempt;
use App\Models\ReviewPhoto;
use App\Models\User;
use App\Services\DemoLogin;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Selama admin demo membuka panel, hanya data contoh yang terbaca. Tanpa ini, nama, alamat, dan rekening pelanggan
 * sungguhan bisa dilihat siapa saja.
 */
class SampleDataOnly implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! app(DemoLogin::class)->sampleDataOnly) {
            return;
        }

        match (true) {
            $model instanceof User => $builder->where(function (Builder $query) use ($model) {
                foreach (DemoLogin::SAMPLE_DOMAINS as $domain) {
                    $query->orWhere($model->qualifyColumn('email'), 'like', "%@{$domain}");
                }
            }),
            $model instanceof OrderReturn, $model instanceof PaymentAttempt => $builder->whereHas('order'),
            $model instanceof ReviewPhoto => $builder->whereHas('review'),
            default => $builder->whereHas('user'),
        };
    }
}
