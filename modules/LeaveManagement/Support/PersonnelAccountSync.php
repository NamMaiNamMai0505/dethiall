<?php

namespace Modules\LeaveManagement\Support;

use Modules\LeaveManagement\Models\LeavePersonnel;

final class PersonnelAccountSync
{
    public static function check(LeavePersonnel $personnel): array
    {
        $account = $personnel->user;
        if (! $personnel->user_id || ! $account || (int) $personnel->user_id !== (int) $account->id) {
            return ['status' => 'unlinked', 'differences' => []];
        }

        $fields = [
            'Họ tên' => [$personnel->name, $account->name],
            'Mã quân nhân' => [$personnel->staff_code, $account->code],
            'Email' => [$personnel->gmail ?: $personnel->email, $account->email],
            'Đơn vị' => [$personnel->unit_id, $account->unit_id],
            'Chức vụ' => [$personnel->position, $account->position?->name],
        ];
        $normalize = static fn ($value) => mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $value)), 'UTF-8');
        $differences = [];
        foreach ($fields as $label => [$profileValue, $accountValue]) {
            $matches = $label === 'Đơn vị'
                ? (int) $profileValue === (int) $accountValue
                : $normalize($profileValue) === $normalize($accountValue);
            if (! $matches) {
                $differences[$label] = [$profileValue, $accountValue];
            }
        }
        if ($account->status !== 1) {
            $differences['Trạng thái tài khoản'] = ['Đang liên kết', 'Không hoạt động'];
        }

        return ['status' => $differences ? 'different' : 'matched', 'differences' => $differences];
    }
}
