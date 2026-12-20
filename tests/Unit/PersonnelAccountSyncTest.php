<?php

namespace Tests\Unit;

use App\Models\User;
use Modules\LeaveManagement\Models\LeavePersonnel;
use Modules\LeaveManagement\Support\PersonnelAccountSync;
use Modules\StandardHours\Models\Position;
use PHPUnit\Framework\TestCase;

class PersonnelAccountSyncTest extends TestCase
{
    private function personnel(): LeavePersonnel
    {
        $account = (new User)->forceFill([
            'id' => 7, 'name' => 'Nguyễn Văn An', 'code' => 'QN001', 'email' => 'an@example.com',
            'unit_id' => 2, 'status' => 1,
        ]);
        $account->setRelation('position', new Position(['name' => 'Nhân viên']));
        $personnel = new LeavePersonnel([
            'user_id' => 7, 'name' => 'Nguyễn Văn An', 'staff_code' => 'QN001',
            'email' => 'an@example.com', 'unit_id' => 2, 'position' => 'Nhân viên',
        ]);

        return $personnel->setRelation('user', $account);
    }

    public function test_matching_link_normalizes_case_and_whitespace(): void
    {
        $personnel = $this->personnel();
        $personnel->name = '  NGUYỄN   VĂN AN  ';
        $personnel->gmail = 'AN@EXAMPLE.COM';
        $personnel->unit_id = '2';

        $this->assertSame(['status' => 'matched', 'differences' => []], PersonnelAccountSync::check($personnel));
    }

    public function test_reports_all_five_different_fields(): void
    {
        $personnel = $this->personnel();
        $personnel->fill(['name' => 'Tên khác', 'staff_code' => 'QN002', 'gmail' => 'other@example.com',
            'unit_id' => 3, 'position' => 'Chỉ huy']);
        $result = PersonnelAccountSync::check($personnel);

        $this->assertSame('different', $result['status']);
        $this->assertSame(['Họ tên', 'Mã quân nhân', 'Email', 'Đơn vị', 'Chức vụ'], array_keys($result['differences']));
        $this->assertSame(['other@example.com', 'an@example.com'], $result['differences']['Email']);
    }

    public function test_same_name_and_email_do_not_replace_an_explicit_link(): void
    {
        $personnel = $this->personnel();
        $personnel->user_id = null;
        $this->assertSame('unlinked', PersonnelAccountSync::check($personnel)['status']);
        $personnel->user_id = 8;
        $this->assertSame('unlinked', PersonnelAccountSync::check($personnel)['status']);
        $personnel->setRelation('user', null);
        $this->assertSame('unlinked', PersonnelAccountSync::check($personnel)['status']);
    }

    public function test_inactive_account_is_not_reported_as_matched(): void
    {
        $personnel = $this->personnel();
        $personnel->user->status = 0;
        $result = PersonnelAccountSync::check($personnel);

        $this->assertSame('different', $result['status']);
        $this->assertArrayHasKey('Trạng thái tài khoản', $result['differences']);
    }

    public function test_missing_account_values_are_reported_without_changing_the_profile(): void
    {
        $personnel = $this->personnel();
        $personnel->user->code = null;
        $personnel->user->setRelation('position', null);

        $this->assertSame(['Mã quân nhân', 'Chức vụ'], array_keys(PersonnelAccountSync::check($personnel)['differences']));
        $this->assertSame('QN001', $personnel->staff_code);
        $this->assertSame('Nhân viên', $personnel->position);
    }
}
