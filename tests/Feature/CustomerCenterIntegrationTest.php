<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Contact;
use App\Models\Faq;
use App\Models\Notice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerCenterIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        $admin = new Admin;
        $admin->name = 'Support Admin';
        $admin->type = 'superadmin';
        $admin->vendor_id = 0;
        $admin->mobile = '01011112222';
        $admin->email = 'support-admin@example.com';
        $admin->password = bcrypt('password');
        $admin->confirm = 'Yes';
        $admin->status = 1;
        $admin->save();

        return $admin;
    }

    public function test_customer_center_does_not_create_sample_data_on_front_access()
    {
        $this->get('/notice')->assertStatus(200)->assertSee('등록된 자료가 없습니다.');
        $this->get('/faq')->assertStatus(200)->assertSee('등록된 자료가 없습니다.');

        $this->assertDatabaseCount('notices', 0);
        $this->assertDatabaseCount('faqs', 0);
    }

    public function test_published_legacy_faq_categories_are_navigable_and_private_categories_are_not_exposed(): void
    {
        Faq::create(['category'=>'환불/반품', 'question'=>'반품 접수 안내', 'answer'=>'운영 답변', 'order'=>1, 'status'=>1]);
        Faq::create(['category'=>'회원정보', 'question'=>'회원정보 안내', 'answer'=>'운영 답변', 'order'=>2, 'status'=>1]);
        Faq::create(['category'=>'비공개 분류', 'question'=>'비공개 질문', 'answer'=>'비공개 답변', 'order'=>3, 'status'=>0]);
        $response = $this->get('/faq')->assertOk()->assertDontSee('비공개 분류');
        $document = new \DOMDocument();
        @$document->loadHTML('<?xml encoding="utf-8" ?>'.$response->getContent());
        $xpath = new \DOMXPath($document);
        $this->assertSame(1, $xpath->query('//nav[@aria-label="질문 분류"]/a[text()="환불/반품"]')->length);
        $this->assertSame(1, $xpath->query('//nav[@aria-label="질문 분류"]/a[text()="회원정보"]')->length);
        $this->get('/faq?'.http_build_query(['category'=>'환불/반품']))->assertOk()
            ->assertSee('반품 접수 안내')->assertDontSee('회원정보 안내');
        $this->getJson('/faq?search_value[]=invalid')->assertUnprocessable()->assertJsonValidationErrors('search_value');
        $this->getJson('/faq?category[]=invalid')->assertUnprocessable()->assertJsonValidationErrors('category');
    }

    public function test_front_notice_uses_admin_notice_data_only()
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->post('/admin/add-edit-notice', [
            'title' => '전체관리자 등록 공지',
            'content' => 'RF-01 고객센터 공지 연동 내용',
            'is_important' => 1,
            'status' => 1,
        ])->assertRedirect('admin/notices');

        Notice::create([
            'title' => '비노출 공지',
            'content' => '사용자에게 보이면 안 되는 내용',
            'status' => 0,
        ]);

        $notice = Notice::where('title', '전체관리자 등록 공지')->firstOrFail();

        $this->get('/notice')
            ->assertStatus(200)
            ->assertSee('전체관리자 등록 공지')
            ->assertDontSee('비노출 공지');

        $this->get("/notice/view/{$notice->id}")
            ->assertStatus(200)
            ->assertSee('RF-01 고객센터 공지 연동 내용');
    }

    public function test_front_faq_uses_admin_faq_data_only()
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->post('/admin/add-edit-faq', [
            'category' => '주문/배송',
            'question' => '전체관리자 등록 FAQ',
            'answer' => 'RF-01 고객센터 FAQ 연동 답변',
            'order' => 1,
            'status' => 1,
        ])->assertRedirect('admin/faqs');

        Faq::create([
            'category' => '기타',
            'question' => '비노출 FAQ',
            'answer' => '사용자에게 보이면 안 되는 답변',
            'status' => 0,
        ]);

        $this->get('/faq')
            ->assertStatus(200)
            ->assertSee('전체관리자 등록 FAQ')
            ->assertSee('RF-01 고객센터 FAQ 연동 답변')
            ->assertDontSee('비노출 FAQ');
    }

    public function test_invalid_contact_fields_or_reused_challenge_do_not_create_records(): void
    {
        $this->actingAs(User::factory()->create())->withSession(['captcha_code' => 'ABCDEFGHJK']);
        $payload = [
            'company_name' => '문의 시연', 'manager_name' => '담당자',
            'manager_tel_1' => '010', 'manager_tel_2' => '1234', 'manager_tel_3' => '5678',
            'manager_email_1' => 'test', 'manager_email_2' => 'example.test',
            'message' => '제휴 문의', 'captcha' => 'ABCDEFGHJK',
            'agree_terms' => 'on', 'agree_privacy' => 'on',
        ];
        $ajax = ['X-Requested-With' => 'XMLHttpRequest'];
        foreach (['manager_tel_2' => 'abc', 'manager_email_2' => 'invalid', 'agree_terms' => 'no',
            'agree_privacy' => 'no', 'message' => str_repeat('가', 3001)] as $key => $invalid) {
            $this->postJson('/contact', [$key => $invalid] + $payload, $ajax)->assertUnprocessable();
        }
        $this->assertDatabaseCount('contacts', 0);
        $this->postJson('/contact', $payload, $ajax)->assertOk();
        $this->postJson('/contact', $payload, $ajax)->assertUnprocessable()->assertJsonValidationErrors('captcha');
        $this->assertDatabaseCount('contacts', 1);
    }

    public function test_front_contact_submission_is_managed_from_admin_contacts()
    {
        $admin = $this->admin();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['captcha_code' => 'ABCDEFGHJK'])
            ->post('/contact', [
                'company_name' => '연동 테스트 회사',
                'manager_name' => '홍길동 팀장',
                'manager_tel_1' => '010',
                'manager_tel_2' => '1234',
                'manager_tel_3' => '5678',
                'manager_email_1' => 'partner',
                'manager_email_2' => 'example.com',
                'message' => '관리자 페이지와 연동되어야 하는 제휴 문의입니다.',
                'captcha' => 'ABCDEFGHJK',
                'agree_terms' => 'on',
                'agree_privacy' => 'on',
            ])
            ->assertRedirect();

        $contact = Contact::where('company', '연동 테스트 회사')->firstOrFail();
        $this->assertSame($user->id, (int) $contact->user_id);
        $this->assertSame('pending', $contact->status);

        $this->actingAs($admin, 'admin')
            ->get('/admin/contacts')
            ->assertStatus(200)
            ->assertSee('연동 테스트 회사')
            ->assertSee('partner@example.com');

        $this->actingAs($admin, 'admin')
            ->get("/admin/view-contact/{$contact->id}")
            ->assertStatus(200)
            ->assertSee('관리자 페이지와 연동되어야 하는 제휴 문의입니다.');

        $this->actingAs($admin, 'admin')
            ->post("/admin/update-contact/{$contact->id}", [
                'status' => 'completed',
                'admin_reply' => '관리자 답변 완료',
            ])
            ->assertRedirect('admin/contacts');

        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'status' => 'completed',
            'admin_reply' => '관리자 답변 완료',
        ]);
        $this->assertNotNull($contact->fresh()->replied_at);
    }

    public function test_faq_visibility_and_deletion_follow_admin_form_values()
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->post('/admin/add-edit-faq', [
            'category' => '회원',
            'question' => '비노출 FAQ 저장 검증',
            'answer' => '활성화 후에만 표시할 답변',
            'order' => 1,
            'status' => '0',
        ])->assertRedirect('admin/faqs');

        $faq = Faq::where('question', '비노출 FAQ 저장 검증')->firstOrFail();
        $this->assertFalse($faq->status);
        $this->get('/faq')->assertOk()->assertDontSee($faq->question);

        $this->post('/admin/add-edit-faq/'.$faq->id, [
            'category' => '회원',
            'question' => '수정 후 노출 FAQ',
            'answer' => '수정 후 공개 답변',
            'order' => 1,
            'status' => '1',
        ])->assertRedirect('admin/faqs');
        $this->get('/faq')->assertOk()->assertSee('수정 후 노출 FAQ')->assertSee('수정 후 공개 답변');

        $this->post('/admin/delete-faq/'.$faq->id)->assertRedirect();
        $this->assertDatabaseMissing('faqs', ['id' => $faq->id]);
        $this->get('/faq')->assertOk()->assertDontSee('수정 후 노출 FAQ');
    }

    public function test_admin_status_changes_and_stale_deletions(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();
        $this->actingAs($admin, 'admin');
        $this->post('/admin/add-edit-notice', [
            'title' => '검수 공지', 'content' => '고객센터 연동 확인', 'status' => 1,
        ])->assertRedirect('admin/notices');
        $notice = Notice::where('title', '검수 공지')->sole();
        $this->post('/admin/add-edit-faq', [
            'category' => '주문/배송', 'question' => '검수 질문', 'answer' => '검수 답변',
            'order' => 1, 'status' => 1,
        ])->assertRedirect('admin/faqs');
        $faq = Faq::where('question', '검수 질문')->sole();
        foreach (['notice' => $notice, 'faq' => $faq, 'user' => $user] as $kind => $record) {
            $labels = $kind === 'notice' ? ['노출', '비노출'] : ['활성', '비활성'];
            foreach ($labels as $expected => $label) {
                $this->postJson("/admin/update-{$kind}-status", [
                    $kind.'_id' => $record->id, 'status' => $label,
                ], ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
                $this->assertSame($expected, (int) $record->fresh()->status);
            }
        }
        $this->get('/notice')->assertOk()->assertSee('검수 공지');
        $this->get('/faq')->assertOk()->assertSee('검수 질문');
        $this->post('/admin/delete-notice-attachment/'.$notice->id)
            ->assertSessionHas('error_message', '삭제할 첨부파일이 없습니다.');
        $this->post('/admin/delete-notice/'.$notice->id)->assertRedirect();
        $this->assertModelMissing($notice);
        $this->post('/admin/delete-notice/'.$notice->id)->assertRedirect('admin/notices')->assertSessionHas('error_message');
        $this->post('/admin/delete-notice-attachment/'.$notice->id)->assertRedirect('admin/notices')->assertSessionHas('error_message');
        $this->post('/admin/delete-user/'.$user->id)->assertSessionHas('success_message', '회원이 삭제되었습니다.');
        $this->assertModelMissing($user);
        $this->post('/admin/delete-user/'.$user->id)->assertRedirect('admin/users')->assertSessionHas('error_message');
    }
}
