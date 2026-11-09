<?php

use App\Models\SpareApprovalPerforma;

it('removes barrack damages from the approval performa statuses', function () {
    $statuses = SpareApprovalPerforma::getStatuses();

    expect($statuses)->toHaveKey('pending');
    expect($statuses)->toHaveKey('approved');
    expect($statuses)->toHaveKey('rejected');
    expect($statuses)->not->toHaveKey('barrack_damages');
});

it('removes the barrack damages helpers from the model', function () {
    expect(method_exists(SpareApprovalPerforma::class, 'isBarrackDamages'))->toBeFalse();
    expect(method_exists(SpareApprovalPerforma::class, 'scopeBarrackDamages'))->toBeFalse();
});
