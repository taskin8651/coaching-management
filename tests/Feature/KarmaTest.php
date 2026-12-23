<?php

namespace Tests\Feature;

use App\Models\KarmaTurn;
use App\Models\Timetable;
use App\Models\User;
use App\Services\KarmaConnection;
use App\Services\KarmaSemantic;
use App\Services\PortalSchedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class KarmaTest extends TestCase
{
    public function test_built_in_erp_questions_cover_every_source_and_respect_custom_links(): void
    {
        $examples = \App\Services\KarmaQuestions::examples();
        $reports = \App\Services\KarmaIntents::reports();
        $this->assertEqualsCanonicalizing(array_keys($reports), array_keys($examples));
        foreach ($examples as $key => $phrases) {
            foreach ($phrases as $phrase) {
                $this->assertSame($key, \App\Services\KarmaQuestions::match($phrase), $phrase);
                $this->assertStringStartsWith($reports[$key][1], \App\Services\KarmaConversation::prompt($phrase), $phrase);
            }
        }
        $this->assertSame('My study materials maths', \App\Services\KarmaIntents::resolve('Please mathematics ke notes chahiye'));
        $this->assertSame('My subject teacher physics', \App\Services\KarmaIntents::resolve('भौतिकी कौन पढ़ाता है?'));
        $this->assertSame('My Marks last 5 months', \App\Services\KarmaIntents::resolve('pichle 5 mahine ka marks'));
        $this->assertNull(\App\Services\KarmaIntents::resolve('Generate 10 physics questions for class 8'));
        $this->assertNull(\App\Services\KarmaIntents::resolve('8th ki fees refund policy'));
        $this->assertSame('Catalogue fees class 8', \App\Services\KarmaIntents::resolve('Please 8th k fees?'));
        $this->assertSame('Catalogue fees class 9', \App\Services\KarmaIntents::resolve('कक्षा ९ की फीस कितनी है?'));
        $this->assertNull(\App\Services\KarmaIntents::resolve('Explain the meaning of attendance'));
        \App\Services\KarmaIntents::save('8th k fees', 'course_fees', null);
        $this->assertSame('Catalogue fees 8th k fees', \App\Services\KarmaIntents::resolve('8th k fees'));
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['karma.enabled' => true, 'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:', 'database.connections.sqlite.url' => null]);
        DB::purge('sqlite');
        (require database_path('migrations/2026_12_15_000001_create_karma_turns.php'))->up();
        (require database_path('migrations/2026_12_15_000002_create_karma_practices.php'))->up();
        (require database_path('migrations/2026_12_16_000003_add_track_to_karma_practices.php'))->up();
        (require database_path('migrations/2026_12_16_000004_add_karma_training_queue.php'))->up();
        (require database_path('migrations/2026_12_17_000001_create_karma_intents.php'))->up();
        DB::unprepared("
            create table academic_years (id integer, name text, status text, is_current integer);
            insert into academic_years values (1, 'Test year', 'active', 1);
            create table roles (id integer, title text);
            create table permissions (id integer, title text);
            create table permission_role (permission_id integer, role_id integer);
            create table role_user (role_id integer, user_id integer);
            create table timetables (academic_year_id integer generated always as (1), id integer, batch_id integer, subject_id integer, day_of_week text, schedule_date text, status text, start_time text, end_time text, room text);
            create table subjects (id integer, name text);
            create table report_cards (academic_year_id integer generated always as (1), student_id integer, exam_id integer, published_to_parent integer, published_at text, marks_obtained real, total_marks real);
            create table exams (academic_year_id integer generated always as (1), id integer, title text);
            create table student_batches (academic_year_id integer generated always as (1), student_id integer, batch_id integer, status text);
            create table notices (academic_year_id integer generated always as (1), id integer, title text, status text, publish_date text, expiry_date text, target_audience text, batch_id integer);
            create table fee_payments (academic_year_id integer generated always as (1), payment_date text, payment_status text, paid_amount integer);
            create table users (id integer, name text);
            create table students (academic_year_id integer generated always as (1), id integer, user_id integer, guardian_user_id integer, batch_id integer);
            create table fee_installments (academic_year_id integer generated always as (1), student_id integer, paid_amount integer, due_amount integer);
            create table student_attendances (academic_year_id integer generated always as (1), student_id integer, attendance_date text, status text);
            insert into roles values (1,'Admin'), (2,'Student');
            insert into permissions values (1,'my_portal_access'),(2,'fee_payment_access');
            insert into permission_role values (1,2),(2,1);
            insert into role_user values (2,10),(2,30),(1,40);
            insert into users values (10,'A'),(20,'B');
            insert into students values (1,10,30,3),(2,20,50,6);
            insert into fee_installments values (1,400,100),(2,800,999);
        ");
        Http::preventStrayRequests();
    }

    private function loginAsId(int $id): void
    {
        $this->actingAs((new User)->forceFill(['id' => $id]));
    }

    public function test_contextual_erp_questions_recheck_permissions_dates_and_substitutes(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-17 11:00', 'Asia/Kolkata'));
        try {
            DB::unprepared("alter table timetables add column teacher_id integer;
                create table teachers (id integer, user_id integer);
                create table timetable_substitutions (academic_year_id integer generated always as (1), id integer, timetable_id integer, substitution_date text, substitute_teacher_id integer);
                insert into teachers values(11,70),(22,80),(33,90);
                insert into users values(70,'Arun'),(80,'Tina'),(90,'OtherBatch');
                insert into subjects values (1,'Science'),(2,'English');
                insert into timetables values
                    (1,3,1,null,'2026-12-17','active','12:00','13:00','A101',11),
                    (2,6,1,null,'2026-12-17','active','11:30','12:00','Z99',33),
                    (3,3,2,'Friday',null,'active','09:00','10:00','A102',11);
                insert into timetable_substitutions values (1,1,'2026-12-17',22);
                alter table fee_installments add column due_date text;
                alter table fee_installments add column status text;
                update fee_installments set due_date='2026-12-20';
                create table holidays (id integer, name text, branch_id integer, date text, start_date text, end_date text, type text, target_mode text, audiences text);
                create table holiday_targets (holiday_id integer,target_type text,target_id integer);
                insert into holidays values(1,'Winter break',null,'2026-12-18',null,null,'mandatory','batch_wise','[\"students\"]'),
                (2,'Private event',null,'2026-12-18',null,null,'mandatory','batch_wise','[\"students\"]');
                insert into holiday_targets values (1,'batch',3),(2,'batch',6);");
            $this->loginAsId(10);
            $ask = fn ($q, $id = null) => $this->postJson('/admin/karma/ask', array_filter(['message' => $q, 'thread' => $id]));
            $id = $ask('Aaj kya padhna hai?')->assertOk()->assertSee('Science')->assertDontSee('Z99')
                ->assertJsonPath('followUps.0', 'Who is the teacher?')->json('thread');
            $ask('Teacher kon hai?', $id)->assertSee('Tina')->assertDontSee('OtherBatch')->assertDontSee('Arun');
            $ask('Aur kal?', $id)->assertSee('English')->assertDontSee('Science');
            $ask('Who is the teacher?', $id)->assertSee('Arun')->assertDontSee('Tina');
            $ask('Meri next class kab hai?')->assertSee('Science')->assertDontSee('Z99');
            $ask('Science ka teacher kon hai?')->assertSee('Arun')->assertDontSee('OtherBatch');
            $ask('Kal coaching band hai?')->assertSee('Winter break')->assertDontSee('Private event');
            $ask('My weekly study plan')->assertSee('45 minutes daily')->assertSee('Science')->assertSee('Mixed test');
            DB::unprepared("alter table student_batches add column subject_id integer;
                create table batch_subject (batch_id integer, subject_id integer);
                create table study_materials (academic_year_id integer generated always as (1), id integer, title text, subject_id integer, branch_id integer, batch_id integer, status text, created_at text);
                insert into subjects values (3,'Physics');
                insert into study_materials values (1,'Momentum',3,null,3,'active',null),
                    (2,'Foreign notes',3,null,6,'active',null),(3,'Hidden notes',3,null,3,'inactive',null);");
            $ask('Physics ke notes do')->assertSee('Momentum')->assertDontSee('Foreign notes')->assertDontSee('Hidden notes');
            $fee = $ask('My fees')->json('thread');
            $ask('Due date?', $fee)->assertSee('20 Dec 2026')->assertSee('100.00')->assertDontSee('999.00');
            $this->assertSame(0, KarmaTurn::whereNotNull('reply')->count());
            $this->loginAsId(30);
            $ask('Aur kal?', $id)->assertNotFound();
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_helpfulness_is_scoped_and_admin_drafts_never_auto_publish(): void
    {
        $this->loginAsId(10);
        config(['karma.url' => 'http://127.0.0.1:11434']);
        Http::fake(['http://127.0.0.1:11434/*' => Http::response(['message' => ['content' => 'Check [confirm detail] with the office.']])]);
        $reply = $this->postJson('/admin/karma/ask', ['message' => 'xyz?'])->assertOk()->json();
        $vote = ['action' => 'rate', 'id' => $reply['id'], 'vote' => 'up'];
        $url = '/admin/karma/history';
        $this->postJson($url, $vote)->assertOk();
        $this->postJson($url, ['action' => 'read', 'thread' => $reply['thread']])->assertJsonPath('0.vote', 'up');
        $this->loginAsId(30);
        $this->postJson($url, $vote)->assertNotFound();
        $draft = ['action' => 'draft', 'id' => $reply['id']];
        $queue = '/admin/karma/training/queue';
        $this->postJson($queue, $draft)->assertForbidden();
        $this->loginAsId(40);
        $this->postJson($queue, $draft)->assertOk()->assertJsonPath('draft', 'Check [confirm detail] with the office.');
        $this->assertSame('pending', KarmaTurn::find($reply['id'])->training_status);
        $this->postJson($url, ['action' => 'stats'])->assertJsonPath('up', 1);
    }

    public function test_study_excerpt_is_not_a_report_or_training_entry(): void
    {
        $this->loginAsId(10);
        config(['karma.url' => 'http://127.0.0.1:11434']);
        Http::fake(['http://127.0.0.1:11434/*' => Http::response(['message' => ['content' => 'A sample lesson.']])]);
        $reply = $this->postJson('/admin/karma/ask', ['message' => "Explain this\n\nExcerpt: My fees and my timetable"])
            ->assertOk()->assertSee('A sample lesson.')->json();
        $this->assertNull(KarmaTurn::find($reply['id'])->training_status);
    }

    public function test_study_memory_is_encrypted_opt_in_scoped_and_resettable(): void
    {
        $disk = \Illuminate\Support\Facades\Storage::fake('local');
        $this->loginAsId(10);
        config(['karma.url' => 'http://127.0.0.1:11434']);
        Http::fake(['http://127.0.0.1:11434/*' => Http::response(['message' => ['content' => 'A force attracts masses.']])]);
        $url = '/admin/karma/history';
        $ask = '/admin/karma/ask';
        $this->postJson($ask, ['message' => 'Explain gravity for beginners', 'regenerate' => true])->assertOk();
        $this->postJson($ask, ['message' => 'Continue my last lesson'])->assertSee('enable previous lessons');
        $profile = ['action' => 'remember', 'goal' => 'NEET', 'language' => 'Hinglish', 'minutes' => 60, 'recall' => true];
        $this->postJson($url, $profile)->assertJsonPath('profile.goal', 'NEET');
        $this->assertStringNotContainsString('Hinglish', $disk->get('karma/preferences/10.enc'));
        $this->postJson($ask, ['message' => 'Continue my last lesson'])->assertSee('attracts masses')->assertSee('Previous lesson used');
        Http::assertSent(fn ($req) => str_contains($req['messages'][0]['content'], 'Hinglish')
            && ($req['messages'][1]['content'] ?? '') === 'Explain gravity for beginners');
        $this->loginAsId(30);
        $this->postJson($url, ['action' => 'memory'])->assertJsonPath('profile', []);
        $this->postJson($url, $profile)->assertOk();
        $this->postJson($ask, ['message' => 'Continue my last lesson'])->assertSee('No previous tutor lesson');
        $this->loginAsId(10);
        $this->postJson($url, ['action' => 'forget'])->assertJsonPath('profile', []);
        $disk->assertMissing('karma/preferences/10.enc');
    }

    public function test_mentor_and_spelling_variants_are_scoped(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->loginAsId(10);
        DB::unprepared("insert into report_cards values(1,1,1,'2026-12-01',72,100),(1,2,0,'2026-12-02',99,100),(2,1,1,'2026-12-01',97,100)");
        foreach ([1 => 'Gravity', 2 => 'Foreign chapter'] as $id => $chapter) {
            \App\Models\KarmaPractice::create(['user_id' => 10, 'student_id' => $id, 'subject' => 'Physics',
                'chapter' => $chapter, 'quantity' => 5, 'score' => 2, 'level' => 'Standard', 'language' => 'English',
                'items' => [], 'submitted_at' => now()]);
        }
        $ask = fn ($q) => $this->postJson('/admin/karma/ask', ['message' => $q])->assertOk();
        $this->postJson('/admin/karma/history', ['action' => 'remember','goal'=>'JEE','language'=>'English','minutes'=>60,'recall'=>false])->assertOk();
        $ask('My weekly study plan')->assertSee('60 minutes daily')->assertSee('Mixed test (40 min)')->assertDontSee('Foreign chapter');
        $ask('My study mentor')->assertSee('60 min')->assertSee('Gravity')->assertSee('72%')->assertDontSee('99%')->assertDontSee('Foreign chapter');
        $ask('plz meri attendnce batao')->assertJsonPath('source','ERP')->assertSee('No attendance');
        $ask('my timetble')->assertSee('No classes listed');
        $ask('मेरी फीस कितनी है')->assertSee('100.00')->assertDontSee('999.00');
        $ask("Solve this photo\n\nExcerpt: 2x + 5 = 17")->assertSee('x = 6')->assertSee('substitution');
        $ask('Solve -3x - 4 = 5')->assertSee('x = -3');
        $this->assertNull(\App\Services\KarmaDoubt::solve('2x + 5 = ?'));
        $this->assertNull(\App\Services\KarmaDoubt::solve('2x = 5x'));
        Http::assertNothingSent();
    }

    public function test_course_fees_and_catalogue_sources_are_live_and_scoped(): void
    {
        DB::unprepared("create table branches (id integer, name text, city text, status text, manager_id integer);
            create table courses (id integer, name text, branch_id integer, duration text, fee real, status text);
            create table batches (id integer, name text, branch_id integer, course_id integer, status text, academic_year_id integer, start_time text, end_time text);
            create table fee_structures (id integer, branch_id integer, academic_year_id integer, course_id integer, batch_id integer,
                standard text, board text, title text, version_no integer, root_fee_structure_id integer, effective_from text, effective_to text, status text, total_fee real);
            create table batch_subject (batch_id integer, subject_id integer);
            alter table students add column branch_id integer;
            alter table students add column course_id integer;
            alter table subjects add column status text;
            alter table subjects add column branch_id integer;
            alter table subjects add column course_id integer;
            insert into branches values(1,'Academy HQ','City A','active',null),(2,'Academy North','City B','active',null);
            insert into courses values(1,'8th',1,'1 Year',44840,'active'),(2,'High School',2,'1 Year',0,'active'),
                (3,'9th',1,'1 Year',55000,'active'),(4,'8th old',1,'1 Year',99999,'inactive');
            insert into batches values(3,'8th ICSE',1,1,'active',1,'14:30','16:00'),(4,'8th CBSE',2,2,'active',1,'15:30','16:00'),
                (5,'8th previous',1,1,'active',2,'07:00','08:00');
            insert into subjects values(1,'Biology','active',1,1),(2,'French','active',2,2);
            insert into batch_subject values(3,1),(4,2);
            update students set branch_id=1,course_id=1 where id=1;
            insert into permissions values(11,'course_access'),(12,'batch_access'),(13,'branch_access'),(14,'fee_structure_access'),(15,'subject_access');
            insert into permission_role values(11,1),(12,1),(13,1),(14,1),(15,1);");
        $this->loginAsId(40);
        $url = '/admin/karma/ask';
        $ask = fn ($q) => $this->postJson($url, ['message' => $q])->assertOk()->assertJsonPath('source','ERP');
        $ask('class 8 ka kitna lagega')->assertSee('44,840.00')->assertDontSee('55,000');
        $ask('आठवीं की फीस कितनी है?')->assertSee('44,840.00')->assertDontSee('55,000');
        $ask('How much does CBSE class 8 cost?')->assertSee('Fee not configured')->assertDontSee('44,840');
        $first = $ask('8th k fees')->assertSee('44,840.00')->assertSee('Fee not configured')->assertDontSee('55,000')->assertDontSee('99,999')->json();
        $this->postJson($url, ['message' => 'aur 9th?', 'thread' => $first['thread']])->assertSee('55,000.00')->assertDontSee('44,840');
        $ask('class 8 CBSE fees')->assertSee('Fee not configured')->assertDontSee('44,840');
        $ask('8th ke batches')->assertSee('8th ICSE')->assertSee('14:30')->assertDontSee('previous');
        $ask('8th subjects')->assertSee('Biology')->assertSee('French');
        $ask('all courses')->assertSee('High School')->assertDontSee('8th old');
        $ask('branches')->assertSee('Academy North');
        $this->travel(61)->seconds(); // Start a fresh request window for custom ERP links.
        $queue = '/admin/karma/training/queue';
        $this->postJson($queue, ['action'=>'link','question'=>'Cost of foundation | Eighth rate','intent'=>'grade_fee_8'])
            ->assertOk()->assertJsonPath('groups.course_fees','Courses, batches and fees')->assertJsonPath('groups.count_batch','Admin module counts');
        DB::table('courses')->where('id',1)->update(['fee'=>45000]);
        $ask('Cost of foundation')->assertSee('45,000')->assertDontSee('55,000');
        $ask('आठवीं की फीस')->assertSee('45,000');
        $this->postJson($queue, ['action'=>'link','question'=>'How many groups are registered','intent'=>'count_batch'])->assertOk();
        $ask('How many groups are registered')->assertSee('Batch records')->assertSee('2')->assertSee('Active');
        DB::unprepared("insert into fee_structures values
            (1,1,1,1,null,null,null,'Class 8',1,null,null,null,'active',42000),
            (2,1,2,1,null,null,null,'Old plan',1,null,null,null,'active',37500),
            (3,1,1,1,null,null,null,'Expired',1,null,null,'2020-01-01','active',29500)");
        $ask('8th ki fees')->assertSee('42,000')->assertDontSee('45,000')->assertDontSee('37,500')->assertDontSee('29,500');
        $this->loginAsId(10);
        $ask('My batches')->assertSee('ICSE')->assertDontSee('CBSE');
        $ask('My course')->assertSee('8th')->assertDontSee('High School');
        $ask('9th k fees')->assertDontSee('55,000');
        $ask('8th fees')->assertSee('42,000')->assertDontSee('Academy North');
        $ask('8th North fees')->assertDontSee('42,000');
        $ask('How many groups are registered')->assertSee('access');
        $ask('My fees')->assertSee('100.00')->assertDontSee('45,000');
        $this->travelBack();
        $this->assertSame(0, KarmaTurn::whereNotNull('reply')->count());
        Http::assertNothingSent();
    }

    public function test_admin_analytics_use_live_data_and_do_not_save_results(): void
    {
        $this->loginAsId(40);
        $ask = fn ($q) => $this->postJson('/admin/karma/ask', ['message'=>$q])->assertOk()->assertJsonPath('source','ERP');
        $ask('Which branch has highest collection?')->assertSee('access')->assertJsonMissingPath('report');
        $day = today('Asia/Kolkata')->toDateString();
        DB::unprepared("insert into permissions values(10,'student_access'),(11,'student_batch_access'),(12,'batch_access'),
            (13,'student_attendance_access'),(14,'teacher_access'),(15,'timetable_access'),(16,'branch_access'),(17,'fee_installment_access');
            insert into permission_role values (10,1),(11,1),(12,1),(13,1),(14,1),(15,1),(16,1),(17,1);
            create table branches (id integer,name text);
            insert into branches values (1,'North'),(2,'South');
            alter table fee_payments add column branch_id integer;
            insert into fee_payments values('$day','paid',300,1),('$day','paid',500,2),('$day','cancelled',5000,1);
            create table batches (academic_year_id integer, id integer,name text,status text);
            insert into batches values(1,3,'8th CBSE','active'),(1,6,'8th ICSE','active'),(2,7,'8th CBSE old','active');
            alter table students add column status text default 'active';
            alter table students add column admission_date text;
            update students set admission_date='$day' where id=1;
            insert into student_batches values(1,3,'active'),(1,3,'active'),(2,3,'inactive');
            alter table student_attendances add column batch_id integer;
            insert into student_attendances values(1,'$day','absent',3),(1,'$day','absent',3),(2,'$day','present',6);
            alter table fee_installments add column status text;
            insert into fee_installments values(1,0,1100,'cancelled');
            alter table timetables add column teacher_id integer;
            create table teachers (id integer,user_id integer);
            insert into teachers values(11,10),(22,20);
            insert into timetables values (1,3,1,null,'$day','active','09:00','10:00','Hall',11),(2,3,1,null,'$day','cancelled','10:00','11:00','Hall',11);
            create table timetable_substitutions(academic_year_id integer,id integer,timetable_id integer,substitution_date text,substitute_teacher_id integer);
            insert into timetable_substitutions values(1,1,1,'$day',22);");
        $ask('8th CBSE mein kitne students hain?')->assertJsonPath('report.rows', [['8th CBSE',1]])->assertDontSee('ICSE');
        $ask('Aaj kaun kaun absent hai?')->assertJsonPath('report.rows', [['A #1',1]]);
        $ask('Kis student ki fees sabse jyada pending hai?')->assertJsonPath('report.rows.0', ['B #2',999]);
        $ask('Kis teacher ki kitni classes hain?')->assertJsonPath('report.rows', [['B #22',1]]);
        $ask('Kis branch ki collection sabse zyada hai?')->assertJsonPath('report.rows', [['South',500],['North',300]]);
        $ask('Is mahine kitne naye admission hue?')->assertSee('Total admissions: 1');
        $this->postJson('/admin/karma/training/queue', ['action'=>'link','intent'=>'branch_income','question'=>'Compare centres'])->assertOk();
        $ask('Compare centres')->assertJsonPath('report.rows.0.0','South');
        $this->loginAsId(10);
        $ask('Compare centres')->assertSee('access')->assertJsonMissingPath('report');
        $ask('Who is absent today?')->assertSee('access')->assertJsonMissingPath('report');
        $this->assertSame(0, KarmaTurn::whereNotNull('reply')->count());
        Http::assertNothingSent();
    }

    public function test_private_sidebar_titles_and_pins(): void
    {
        $disk = \Illuminate\Support\Facades\Storage::fake('local');
        $this->loginAsId(10);
        $url = '/admin/karma/history';
        $id = $this->postJson('/admin/karma/ask',['message'=>'My fees'])->json('thread');
        $this->postJson('/admin/karma/ask',['message'=>'Attendance'])->assertOk();
        $this->postJson($url,['action'=>'rename','thread'=>$id,'title'=>'Term budget'])->assertOk();
        $this->postJson($url,['action'=>'pin','thread'=>$id])->assertOk();
        $this->postJson($url,['action'=>'list'])->assertJsonPath('0.title','Term budget')->assertJsonPath('0.pinned',true);
        $this->assertStringNotContainsString('Term budget',$disk->get('karma/threads/10.enc'));
        $this->loginAsId(30);
        $this->postJson($url,['action'=>'rename','thread'=>$id,'title'=>'Other'])->assertNotFound();
        $this->postJson($url,['action'=>'list'])->assertJsonCount(0);
        $this->loginAsId(10);
        $this->postJson($url,['action'=>'unpin','thread'=>$id])->assertOk();
        $this->postJson($url,['action'=>'list'])->assertJsonPath('1.pinned',false);
        $this->postJson($url,['action'=>'delete','thread'=>$id])->assertOk();
        $disk->assertMissing('karma/threads/10.enc');
    }

    public function test_access_and_widget(): void
    {
        $this->postJson('/admin/karma/ask', ['message' => 'My fees'])->assertUnauthorized();
        $this->loginAsId(10);
        $this->getJson('/admin/karma/guide')->assertForbidden();
        $this->view('partials.karma')->assertSee('Karma AI')->assertDontSee('Save guide');
        $this->postJson('/admin/karma/ask', ['message' => 'Today collection'])->assertSee('access');
        $this->postJson('/admin/karma/ask', ['message' => ' '])->assertUnprocessable();
    }

    public function test_student_and_parent_scope(): void
    {
        $this->loginAsId(10);
        $this->postJson('/admin/karma/ask', ['message' => 'Mera kitna paisa baki h?'])->assertSee('100.00')->assertDontSee('999.00');
        $this->postJson('/admin/karma/ask', ['message' => 'Meri fees', 'student_id' => 2])
            ->assertOk()->assertSee('100.00')->assertJsonPath('answer', fn ($value) => ! str_contains($value, '999'));
        $this->loginAsId(30);
        $this->postJson('/admin/karma/ask', ['message' => 'My fees', 'student_id' => 2])
            ->assertSee('access')->assertJsonPath('answer', fn ($value) => ! str_contains($value, '999'));
        $this->postJson('/admin/karma/ask', ['message' => 'My fees', 'student_id' => 1])->assertSee('100.00');
    }

    public function test_late_counts_as_present(): void
    {
        $this->loginAsId(10);
        foreach (['present', 'late', 'absent'] as $status) {
            DB::table('student_attendances')->insert(['student_id' => 1, 'attendance_date' => today()->toDateString(), 'status' => $status]);
        }
        $this->postJson('/admin/karma/ask', ['message' => 'Attendance'])->assertSee('66.7%');
    }

    public function test_admin_collection_excludes_cancelled_payments(): void
    {
        $this->loginAsId(40);
        foreach (['paid', 'cancelled'] as $status) {
            DB::table('fee_payments')->insert(['payment_date' => today()->toDateString(), 'payment_status' => $status, 'paid_amount' => 600]);
        }
        $this->postJson('/admin/karma/ask', ['message' => 'Aaj ka collection'])->assertSee('600.00');
    }

    public function test_notices_are_filtered_by_batch_and_date(): void
    {
        $this->loginAsId(10);
        DB::unprepared("insert into notices values
            (1,'Relevant','published','2020-01-01',null,'batch',3),
            (2,'Different','published','2020-01-01',null,'batch',6),
            (3,'Expired','published','2020-01-01','2021-01-01','all',null)");
        $this->postJson('/admin/karma/ask', ['message' => 'Notices'])->assertSee('Relevant')->assertDontSee('Different')->assertDontSee('Expired');
    }

    public function test_timetable_and_result_visibility(): void
    {
        $this->loginAsId(10);
        $weekday = strtolower(today()->format('l'));
        DB::unprepared("insert into subjects values (1,'Biology');
            insert into timetables values
            (1,3,1,'$weekday',null,'active','12:00','13:00','A101'),
            (2,6,1,'$weekday',null,'active','12:00','13:00','A102'),
            (3,3,1,'$weekday',null,'cancelled','14:00','15:00','A103');
            insert into report_cards values
            (1,1,1,'2026-01-01',70,100),
            (1,2,0,'2026-02-01',90,100),
            (2,2,1,'2026-03-01',95,100);
            insert into exams values (1,'Test One'),(2,'Test Two')");
        $this->postJson('/admin/karma/ask', ['message' => 'My classes today'])
            ->assertSee('Biology')->assertSee('A101')->assertDontSee('A102')->assertDontSee('A103');
        $this->postJson('/admin/karma/ask', ['message' => 'Report card'])
            ->assertSee('Test One')->assertDontSee('Test Two');
    }

    public function test_dynamic_timetable_is_live_scoped_and_not_stored_in_history(): void
    {
        $url = '/admin/karma/ask';
        $queue = '/admin/karma/training/queue';
        $this->loginAsId(10);
        $phrase = ['message' => 'Mera aaj kon subject k class h?'];
        $this->postJson($url, $phrase)->assertSee('No classes listed')->assertDontSee('I am sorry');
        $today = today('Asia/Kolkata')->toDateString();
        $tomorrow = today('Asia/Kolkata')->addDay()->toDateString();
        DB::unprepared("insert into subjects values (1,'Biology'),(2,'English');
            insert into timetables values
            (1,3,1,null,'$today','active','12:00','13:00','A101'),
            (2,6,1,null,'$today','active','12:00','13:00','A102'),
            (3,3,1,null,'$today','cancelled','14:00','15:00','A103'),
            (4,3,2,null,'$tomorrow','active','09:00','10:00','A104')");
        $this->postJson($url, $phrase + ['student_id' => 2])->assertJsonPath('source', 'ERP')
            ->assertSee('Biology')->assertSee('A101')->assertDontSee('A102')->assertDontSee('A103')->assertDontSee('A104');
        $this->postJson($url, ['message' => 'Aaj mere konse subjects hain?'])->assertJsonPath('answer', fn (string $answer) => str_contains($answer, 'Biology • 12:00–13:00'))->assertDontSee('English');
        DB::table('subjects')->where('id', 1)->update(['name' => 'Chemistry']);
        $this->postJson($url, $phrase)->assertJsonPath('answer', fn (string $answer) => str_contains($answer, 'Chemistry • 12:00–13:00'))->assertDontSee('Biology');
        DB::table('timetables')->where('id', 1)->update(['room' => 'A201']);
        $this->postJson($url, ['message' => 'Aaj kya padhaya jayega?'])->assertSee('A201');
        $this->assertSame(0, KarmaTurn::whereNotNull('reply')->count());
        $this->assertSame(0, KarmaTurn::whereNotNull('training_status')->count());
        $link = ['action' => 'link', 'intent' => 'tomorrow', 'question' => 'Next day plan | कल क्या पढ़ना है'];
        $this->postJson($queue, $link)->assertForbidden();
        $this->loginAsId(40);
        $this->get('/admin/karma/training')->assertSee('Dynamic ERP');
        $this->postJson($queue, ['intent' => 'unknown'] + $link)->assertUnprocessable();
        $this->postJson($queue, ['question' => 'OTP 123456'] + $link)->assertUnprocessable();
        $id = $this->postJson($queue, $link)->assertOk()->json('mappings.0.id');
        $this->postJson($queue, ['id' => $id, 'question' => 'aaj kya padhaya jayega'] + $link)->assertUnprocessable();
        $this->loginAsId(10);
        $this->postJson($url, ['message' => 'कल क्या पढ़ना है?'])->assertSee('English')->assertSee('A104')->assertDontSee('A201');
        $this->loginAsId(40);
        $changed = $this->postJson($queue, ['id' => $id, 'question' => 'My custom wording', 'intent' => 'fees'] + $link)->assertOk()->json('mappings.0.id');
        $this->postJson($queue, ['action' => 'unlink', 'id' => $id])->assertConflict();
        $this->postJson($queue, ['action' => 'unlink', 'id' => $changed])->assertOk()->assertJsonCount(1, 'mappings');
    }

    public function test_unanswered_question_can_be_approved_as_a_live_report(): void
    {
        $this->app->useStoragePath(sys_get_temp_dir().'/karma-intent-'.bin2hex(random_bytes(6)));
        $ask = '/admin/karma/ask';
        $queue = '/admin/karma/training/queue';
        $message = ['message' => 'Fee ka hisaab dikhao'];
        $this->loginAsId(10);
        $id = $this->postJson($ask, $message)->assertSee('I am sorry')->json('id');
        $this->loginAsId(40);
        $this->postJson($queue, ['action' => 'train', 'id' => $id, 'question' => $message['message'], 'intent' => 'fees'])
            ->assertOk()->assertJsonPath('total', 0)->assertJsonPath('guide', '');
        $this->loginAsId(10);
        $this->postJson($ask, $message)->assertSee('100.00')->assertDontSee('999.00');
        $this->loginAsId(30);
        $this->postJson($ask, $message + ['student_id' => 2])->assertSee('access')->assertDontSee('999.00');
        $this->postJson($ask, $message + ['student_id' => 1])->assertSee('100.00');
    }

    public function test_disabled_and_offline_behavior(): void
    {
        $this->loginAsId(40);
        $this->view('partials.karma')->assertSee('AI training ↗');
        config(['karma.enabled' => false]);
        $this->postJson('/admin/karma/ask', ['message' => 'Explain gravity'])->assertNotFound();
        config(['karma.enabled' => true, 'karma.url' => 'https://example.com']);
        Http::fake();
        $this->postJson('/admin/karma/ask', ['message' => 'Explain gravity'])->assertSee('currently unavailable');
        Http::assertNothingSent();
    }

    public function test_admin_reports_require_permission_and_filter_status(): void
    {
        DB::unprepared("create table expenses (academic_year_id integer generated always as (1), expense_date text,status text,amount integer);
            insert into permissions values (3,'expense_access'),(4,'fee_installment_access');
            insert into permission_role values (3,1),(4,1)");
        foreach (['paid', 'pending'] as $status) {
            DB::table('expenses')->insert(['expense_date' => today()->toDateString(), 'status' => $status, 'amount' => 300]);
        }
        $this->loginAsId(10);
        $this->postJson('/admin/karma/ask', ['message' => 'Monthly expenses'])->assertSee('access')->assertDontSee('300.00');
        $this->loginAsId(40);
        $this->postJson('/admin/karma/ask', ['message' => 'Monthly expenses'])->assertSee('300.00');
        $this->postJson('/admin/karma/ask', ['message' => 'Pending fees'])->assertSee('1,099.00');
        $this->postJson('/admin/karma/ask', ['message' => 'Total refunds'])->assertSee('access');
    }

    public function test_upcoming_exam_is_restricted_to_assigned_subjects(): void
    {
        $this->loginAsId(10);
        DB::unprepared("alter table student_batches add column subject_id integer;
            insert into student_batches values (1,3,'active',11);
            alter table exams add column batch_id integer;
            alter table exams add column subject_id integer;
            alter table exams add column status text;
            alter table exams add column exam_date text;
            alter table exams add column start_time text;
            insert into exams values (1,'Physics',3,11,'active','2099-01-01','10:00'),
            (2,'Chemistry',3,12,'active','2099-01-02','10:00'),
            (3,'Maths',6,11,'active','2099-01-02','10:00')");
        $this->postJson('/admin/karma/ask', ['message' => 'Agla exam kab hai'])->assertSee('Physics')->assertDontSee('Maths')->assertDontSee('Chemistry');
    }

    public function test_document_review_publishing_and_removal(): void
    {
        $folder = sys_get_temp_dir().'/karma-'.bin2hex(random_bytes(6));
        mkdir($folder.'/app', 0700, true);
        $original = storage_path();
        $url = '/admin/karma/library';
        $data = ['action' => 'save', 'title' => 'Scholarship policy', 'published' => false, 'pages' => [null, 'NEET scholarship applications close on 31 May.']];
        try {
            $this->app->useStoragePath($folder);
            $this->loginAsId(10);
            $this->getJson($url)->assertForbidden();
            $this->postJson($url, $data)->assertForbidden();
            $this->loginAsId(40);
            $this->postJson($url, array_merge($data, ['pages' => [null]]))->assertUnprocessable();
            $draft = $this->postJson($url, $data)->assertOk()->json('0');
            $this->postJson('/admin/karma/ask', ['message' => 'NEET scholarship'])->assertDontSee('31 May');
            $edit = array_merge($draft, ['action' => 'save', 'published' => true]);
            $live = $this->postJson($url, $edit)->assertOk()->json('0');
            $this->postJson($url, $edit)->assertConflict();
            $this->loginAsId(10);
            $this->postJson('/admin/karma/ask', ['message' => 'नीट छात्रवृत्ति कब है'])->assertSee('31 May')->assertJsonPath('source', 'Scholarship policy · Page 2');
            $this->loginAsId(40);
            $this->postJson($url, ['action' => 'remove', 'id' => $live['id'], 'version' => $live['version']])->assertExactJson([]);
            $this->postJson('/admin/karma/ask', ['message' => 'NEET scholarship'])->assertDontSee('31 May');
        } finally {
            $this->app->useStoragePath($original);
            foreach (['karma-library.json', 'karma-library.json.lock'] as $file) {
                if (is_file($folder.'/app/'.$file)) {
                    unlink($folder.'/app/'.$file);
                }
            }
            rmdir($folder.'/app');
            rmdir($folder);
        }
    }

    public function test_module_counts_require_admin_and_module_gate(): void
    {
        DB::unprepared("create table batches (academic_year_id integer generated always as (1), id integer); insert into batches values (1),(2);
            insert into permissions values (5,'batch_access');
            insert into permission_role values (5,1),(5,2)");
        $this->loginAsId(10);
        $this->postJson('/admin/karma/ask', ['message' => 'Total batches'])->assertSee('access');
        $this->loginAsId(40);
        $this->postJson('/admin/karma/ask', ['message' => 'Total batches'])->assertSee('all dates')->assertSee('2');
        $this->postJson('/admin/karma/ask', ['message' => 'Kitne batches hain?'])->assertSee('all dates');
        $this->postJson('/admin/karma/ask', ['message' => 'Total teachers'])->assertSee('access');
    }

    public function test_encrypted_history_is_private_and_supports_review(): void
    {
        $this->loginAsId(10);
        Http::fake(['127.0.0.1:11434/*' => Http::response(['message' => ['content' => 'Sample answer']])]);
        $ask = '/admin/karma/ask';
        $url = '/admin/karma/history';
        $sent = $this->postJson($ask, ['message' => 'Explain gravity'])->assertOk()->json();
        $thread = $sent['thread'];
        $id = $sent['id'];
        $stored = DB::table('karma_turns')->first();
        $this->assertStringNotContainsString('gravity', $stored->question);
        $this->assertStringNotContainsString('Sample answer', $stored->reply);
        $this->postJson($url, ['action' => 'list'])->assertJsonPath('0.thread', $thread);
        $this->postJson($url, ['action' => 'stats'])->assertForbidden();
        $this->loginAsId(30);
        $this->postJson($url, ['action' => 'read', 'thread' => $thread])->assertExactJson([]);
        $this->postJson($url, ['action' => 'delete', 'thread' => $thread])->assertJsonPath('deleted', 0);
        $this->postJson($url, ['action' => 'flag', 'id' => $id])->assertNotFound();
        $this->postJson($ask, ['thread' => $thread, 'message' => 'What about it?'])->assertNotFound();
        $this->loginAsId(10);
        $this->postJson($url, ['action' => 'flag', 'id' => $id])->assertOk();
        $this->loginAsId(40);
        $this->postJson($url, ['action' => 'stats'])->assertJsonPath('review.0.id', $id)->assertJsonPath('users', 1);
        $this->postJson($url, ['action' => 'correct', 'id' => $id, 'correction' => 'Corrected explanation'])->assertOk();
        $this->loginAsId(10);
        $this->postJson($url, ['action' => 'read', 'thread' => $thread])->assertSee('Corrected explanation');
        $this->postJson($ask, ['thread' => $thread, 'message' => 'Give another example'])->assertOk();
        Http::assertSent(fn ($r) => ($r['messages'][2]['content'] ?? null) === 'Corrected explanation');
        $this->postJson($url, ['action' => 'delete', 'thread' => $thread])->assertJsonPath('deleted', 2);
    }

    public function test_reports_and_erp_history_redaction(): void
    {
        $this->loginAsId(40);
        DB::unprepared("insert into permissions values (3,'student_access'),(4,'fee_installment_access'),(5,'batch_access'),(6,'student_attendance_access');
            insert into permission_role values (3,1),(4,1),(5,1),(6,1);
            update users set name='Rahul' where id=10;
            create table batches (academic_year_id integer generated always as (1), id integer,name text);
            insert into batches values(3,'Alpha'),(6,'Beta');
            alter table student_attendances add column batch_id integer;");
        $url = '/admin/karma/ask';
        $this->postJson($url, ['message' => 'Rahul ki kitni fees pending hai?'])->assertSee('100.00')->assertDontSee('999.00');
        $this->assertNull(DB::table('karma_turns')->first()->reply);
        DB::table('users')->where('id', 20)->update(['name' => 'Rahul']);
        $this->postJson($url, ['message' => 'Rahul ki fees pending'])->assertSee('unique match');
        foreach ([3 => 'absent', 6 => 'present'] as $batch => $status) {
            DB::table('student_attendances')->insert(['attendance_date' => today()->toDateString(), 'batch_id' => $batch, 'status' => $status]);
        }
        $this->postJson($url, ['message' => 'Kis batch mein sabse kam attendance hai?'])->assertSeeInOrder(['Alpha', 'Beta']);
        foreach ([0, 2, 8] as $months) {
            DB::table('fee_payments')->insert(['payment_date' => today()->subMonthsNoOverflow($months)->toDateString(), 'paid_amount' => 500, 'payment_status' => 'paid']);
        }
        $this->postJson($url, ['message' => 'Pichhle 6 mahine ka collection'])->assertSee('Total')->assertDontSee('1,000.00')->assertSee('500.00');
        $this->postJson($url, ['message' => 'compare profit'])->assertSee('access');
        $this->loginAsId(10);
        $this->postJson($url, ['message' => '6 months collection'])->assertSee('access');
    }

    public function test_semantic_index_is_versioned_and_unpublished_text_is_excluded(): void
    {
        $this->loginAsId(40);
        $doc = ['title' => 'Sample', 'pages' => ['Green library', 'Blue office'], 'published' => true, 'version' => (string) Str::uuid()];
        $service = app(KarmaSemantic::class);
        Http::fakeSequence()->push(['embeddings' => [[1, 0], [0, 1]]])->push(['embeddings' => [[0, 1]]])->push(['message' => ['content' => '{"choice":1}']]);
        try {
            $this->assertSame(2, $service->index($doc)['done']);
            $this->assertSame('Blue office', $service->retrieve('Test question', [$doc])['answer']);
            $doc['published'] = false;
            $this->assertNull($service->retrieve('Test question', [$doc]));
        } finally {
            $service->forget($doc);
        }
    }

    public function test_quiz_batches_include_numbered_answers(): void
    {
        $this->loginAsId(10);
        $item = ['question' => 'Which unit measures force?', 'correct' => 'Newton', 'distractors' => ['Joule', 'Volt', 'Ohm']];
        Http::fakeSequence()->push(['message' => ['content' => json_encode(array_fill(0, 5, $item))]])->push(['message' => ['content' => json_encode([$item])]]);
        $url = '/admin/karma/ask';
        $first = $this->postJson($url, ['message' => 'NEET 6 MCQs'])->assertJsonPath('next', 5)->json();
        $last = $this->postJson($url, ['message' => 'NEET 6 MCQs', 'thread' => $first['thread'], 'offset' => 5])->assertJsonPath('next', null)->json('answer');
        preg_match('/([A-D])\) Newton/', $last, $key);
        $this->assertStringContainsString('6. '.$key[1], $last);
    }

    public function test_status_is_admin_only_and_checks_both_models(): void
    {
        $url = '/admin/karma/history';
        Http::fake(['127.0.0.1:11434/api/tags' => Http::response(['models' => [['name' => config('karma.model')], ['name' => config('karma.embedding')]]])]);
        $this->loginAsId(10);
        $this->postJson($url, ['action' => 'status'])->assertForbidden();
        Http::assertNothingSent();
        $this->loginAsId(40);
        $this->postJson($url, ['action' => 'status'])->assertOk()->assertJsonPath('tutor', true)->assertJsonPath('search', true);
        Http::assertSentCount(1);
    }

    public function test_unconfigured_remote_connection_never_sends_data(): void
    {
        Http::fake();
        $client = app(KarmaConnection::class);
        foreach (['http://example.com:11434', 'https://example.com', 'https://example.com/api', 'http://127.0.0.1:99999'] as $url) {
            config(['karma.url' => $url]);
            $this->assertNull($client->endpoint());
        }
        Http::assertNothingSent();
    }

    public function test_teacher_can_only_see_own_current_batches_without_full_batch_permission(): void
    {
        DB::unprepared("insert into roles values (3,'Teacher');
            insert into role_user values (3,70);
            insert into permissions values (12,'timetable_access');
            insert into permission_role values (12,3);
            create table teachers (id integer,user_id integer);
            insert into teachers values (11,70),(22,80);
            create table teacher_assignments (academic_year_id integer generated always as (1), teacher_id integer,batch_id integer,status text);
            create table batches (academic_year_id integer generated always as (1), id integer,name text,status text);
            insert into batches values (1,'Assigned','active'),(2,'Scheduled','active'),(3,'Foreign','active'),(4,'Old','active'),(5,'Disabled','inactive');
            insert into teacher_assignments values (11,1,'active'),(22,3,'active'),(11,5,'active');
            alter table timetables add column teacher_id integer;
            insert into timetables(teacher_id,batch_id,schedule_date,status) values (11,2,null,'scheduled'),(11,4,'2025-01-01','scheduled'),(22,3,null,'scheduled')");
        $this->loginAsId(70);
        $this->postJson('/admin/karma/ask', ['message' => 'Mere batches'])->assertSee('Assigned, Scheduled')->assertDontSee('Foreign')->assertDontSee('Disabled')->assertDontSee('Old');
        $this->postJson('/admin/karma/ask', ['message' => 'Today collection'])->assertSee('access');
    }

    public function test_week_excludes_expired_and_future_dates_and_preserves_recurring_classes(): void
    {
        DB::unprepared("insert into timetables(id,day_of_week,schedule_date,status) values
            (1,'Tuesday','2026-07-28','scheduled'),(2,'thursday',null,'scheduled'),(3,'Tuesday','2026-12-16','scheduled'),
            (4,'Friday','2026-12-25','scheduled'),(5,'Tuesday',null,'cancelled')");
        $rows = PortalSchedule::week(Timetable::query(), Carbon::parse('2026-12-15'));
        $this->assertSame(['Wednesday', 'Thursday'], $rows->pluck('day_of_week')->all());
    }

    public function test_parent_selection_is_enforced_for_progress_and_comparisons(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00'));
        DB::unprepared("update students set guardian_user_id=30 where id=2;
            insert into exams values (1,'First'),(2,'Second'),(3,'Hidden');
            insert into report_cards values(1,1,1,'2026-11-11',60,100),(1,2,1,'2026-12-02',40,50),(1,3,0,'2026-12-03',95,100),(2,3,1,'2026-12-04',98,100);
            insert into student_attendances values(1,'2026-12-02','present'),(1,'2026-12-03','absent');
            alter table fee_payments add column student_id integer;
            insert into fee_payments values ('2026-11-10','paid',200,1),('2026-12-01','paid',400,1),('2026-12-03','cancelled',500,1),('2026-12-03','paid',999,2)");
        $this->loginAsId(30);
        $ask = fn ($msg, $id) => $this->postJson('/admin/karma/ask', ['message' => $msg, 'student_id' => $id]);
        $ask('Performance', null)->assertSee('select');
        $ask('Performance', 44)->assertSee('access');
        $ask('Performance', 1)->assertSee('+20.0')->assertDontSee('Hidden');
        $ask('Compare fees', 1)->assertSee('200.00')->assertSee('400.00')->assertDontSee('999.00');
        $ask('Compare results', 1)->assertSee('60%')->assertSee('80%');
        $ask('Attandance 75% kaise karun?', 1)->assertSee('next 2 classes');
        $ask('Aaj ki attendance', 1)->assertSee('No attendance');
    }

    public function test_chat_page_and_tutor_stream_save_one_complete_reply(): void
    {
        $this->getJson('/admin/karma/chat')->assertUnauthorized();
        $this->loginAsId(10);
        $this->get('/admin/karma/chat')->assertOk()->assertSee('My performance')->assertSee('Print / PDF')->assertDontSee('data-review>', false);
        Http::fake(['127.0.0.1:11434/*' => Http::response(
            '{"message":{"content":"Light "},"done":false}'."\n".'{"message":{"content":"energy"},"done":true}'."\n", 200, ['Content-Type' => 'application/x-ndjson'])]);
        $result = $this->postJson('/admin/karma/ask', ['message' => 'Explain photosynthesis', 'stream' => true])->assertOk();
        $events = collect(explode("\n", trim($result->streamedContent())))->map(fn ($line) => json_decode($line, true));
        $this->assertSame('Light ', $events[0]['delta']);
        $this->assertSame('Light energy', $events->last()['result']['answer']);
        $this->assertSame(1, DB::table('karma_turns')->count());
        $this->assertSame('Light energy', KarmaTurn::first()->reply);
    }

    public function test_study_page_and_local_logo(): void
    {
        $this->getJson('/admin/karma/study')->assertUnauthorized();
        $this->loginAsId(10);
        $this->get('/admin/karma/study')->assertOk()->assertSee('karmayoga-logo.webp')->assertSee('Report builder')->assertDontSee('All branches');
        $this->get('/admin/karma/chat')->assertOk()->assertSee('karmayoga-logo.webp')->assertSee('data-study')
            ->assertSee('Hello! Ask me')->assertSee('Type your question')->assertDontSee('Namaste')->assertDontSee('Apna sawaal');
    }

    public function test_class_one_completes_without_repeating_even_when_model_repeats(): void
    {
        $this->loginAsId(10);
        Http::fake(['127.0.0.1:11434/*' => Http::response(['message' => ['content' => '[{"a":3,"b":2}]']])]);
        $url = '/admin/karma/practice';
        foreach (['Mixed topics', 'Addition', 'Subtraction', 'Comparing numbers'] as $chapter) {
            $this->travel(61)->seconds();
            $data = ['action' => 'start', 'track' => 'Class 1', 'subject' => 'Mathematics',
                'chapter' => $chapter, 'level' => 'Foundation', 'quantity' => 50, 'language' => 'English'];
            for ($i = 1; $i <= 10; $i++) {
                $draft = $this->postJson($url, $data)->assertOk()->assertJsonCount($i * 5, 'questions')->json();
                $data = ['action' => 'more', 'id' => $draft['id']];
            }
            $this->assertCount(50, array_unique(array_column($draft['questions'], 'text')));
            $answers = [];
            foreach ($draft['questions'] as $q) {
                $this->assertCount(4, array_unique($q['options']));
                $this->assertArrayNotHasKey('correct', $q);
                if (in_array($chapter, ['Addition', 'Subtraction'])) {
                    [$x, $op, $y] = explode(' ', $q['text']);
                    $answer = $op === '+' ? $x + $y : $x - $y;
                    $answers[] = array_search((string) $answer, $q['options'], true);
                }
            }
            if ($answers) {
                $this->postJson($url, ['action' => 'submit', 'id' => $draft['id'], 'answers' => $answers])
                    ->assertOk()->assertJsonPath('score', 50);
            }
        }
    }

    public function test_duplicate_only_batch_retries_before_returning_to_browser(): void
    {
        $this->loginAsId(10);
        $one = ['question' => 'Which unit measures pressure?', 'correct' => 'Pascal', 'distractors' => ['Watt', 'Newton', 'Joule']];
        $two = ['question' => 'Which unit measures force?', 'correct' => 'Newton', 'distractors' => ['Watt', 'Pascal', 'Joule']];
        Http::fakeSequence()
            ->push(['message' => ['content' => json_encode([$one, $one])]])
            ->push(['message' => ['content' => json_encode([$one])]])
            ->push(['message' => ['content' => json_encode([$two])]]);
        $url = '/admin/karma/practice';
        $id = $this->postJson($url, ['action' => 'start', 'track' => 'Class 8', 'subject' => 'Science',
            'level' => 'Standard', 'quantity' => 2, 'language' => 'English'])->assertOk()->assertJsonCount(1, 'questions')->json('id');
        $this->postJson($url, ['action' => 'more', 'id' => $id])->assertOk()->assertJsonPath('questions.1.text', $two['question']);
        Http::assertSentCount(3);
    }

    public function test_quiz_retries_duplicate_options_without_saving_an_invalid_paper(): void
    {
        $this->loginAsId(10);
        $item = ['question' => 'What is the degree of x squared?', 'correct' => '2', 'distractors' => ['0', '1', '3']];
        Http::fakeSequence()
            ->push(['message' => ['content' => json_encode([['question' => "Degree?\nA) 1\nB) 2\nCorrect Answer: 2"] + $item])]])
            ->push(['message' => ['content' => json_encode([['correct' => '1'] + $item])]])
            ->push(['message' => ['content' => json_encode([$item])]]);
        $this->postJson('/admin/karma/practice', [
            'action' => 'start', 'track' => 'Class 9', 'subject' => 'Mathematics',
            'chapter' => 'Polynomials', 'level' => 'Standard', 'quantity' => 1, 'language' => 'English',
        ])->assertOk()->assertJsonCount(4, 'questions.0.options');
        Http::assertSentCount(3);
        $this->assertDatabaseCount('karma_practices', 1);
    }

    public function test_practice_keeps_valid_questions_and_completes_missing_items(): void
    {
        $this->loginAsId(10);
        $item = ['question' => 'Which unit measures pressure?', 'correct' => 'Pascal', 'distractors' => ['Watt', 'Newton', 'Joule']];
        $second = ['question' => 'Which unit measures force?', 'correct' => 'Newton', 'distractors' => ['Watt', 'Pascal', 'Joule']];
        Http::fakeSequence()
            ->push(['message' => ['content' => json_encode([$item, ['correct' => 'Watt'] + $second])]])
            ->push(['message' => ['content' => json_encode([$second])]]);
        $url = '/admin/karma/practice';
        $id = $this->postJson($url, [
            'action' => 'start', 'track' => 'Class 8', 'subject' => 'Science',
            'chapter' => 'Force and pressure', 'level' => 'Standard', 'quantity' => 2, 'language' => 'English',
        ])->assertOk()->assertJsonCount(1, 'questions')->json('id');
        $this->postJson($url, ['action' => 'more', 'id' => $id])->assertOk()
            ->assertJsonPath('track', 'Class 8')->assertJsonCount(2, 'questions');
    }

    public function test_ai_course_targets_and_separate_practice_scores(): void
    {
        $this->loginAsId(10);
        $this->get('/admin/karma/study')->assertOk()->assertSee('AI test generator')
            ->assertSee('Class 8')->assertSee('Class 9')->assertSee('Class 12')->assertSee('JEE Main')
            ->assertSee('JEE Advanced')->assertSee('NEET UG')->assertSee('Accountancy');
        Http::fake(['127.0.0.1:11434/*' => Http::response(['message' => ['content' => json_encode([
            ['question' => 'Which pigment captures light?', 'correct' => 'Chlorophyll', 'distractors' => ['Sugar', 'Salt', 'Water']],
        ])]])]);
        $url = '/admin/karma/practice';
        $payload = ['action' => 'start', 'subject' => 'Biology', 'quantity' => 1, 'level' => 'Standard', 'language' => 'English'];
        foreach (['Class 12', 'NEET UG'] as $track) {
            $draft = $this->postJson($url, ['track' => $track] + $payload)->assertOk()
                ->assertJsonPath('track', $track)->assertJsonPath('chapter', 'Mixed topics')->json();
            Http::assertSent(fn ($req) => str_contains($req['messages'][1]['content'], "Target: $track.")
                && str_contains($req['messages'][1]['content'], 'Cover different topics'));
            $correct = array_search('Chlorophyll', $draft['questions'][0]['options']);
            $this->postJson($url, ['action' => 'submit', 'id' => $draft['id'], 'answers' => [$correct]])->assertOk();
        }
        $today = today('Asia/Kolkata')->toDateString();
        $this->postJson('/admin/karma/report', ['type' => 'practice', 'format' => 'preview', 'from' => $today, 'to' => $today])
            ->assertOk()->assertJsonCount(2, 'rows')->assertSee('Class 12')->assertSee('NEET UG');
    }

    public function test_chapter_paper_is_owned_blind_and_graded_once(): void
    {
        $this->loginAsId(10);
        Http::fake(['127.0.0.1:11434/*' => Http::response(['message' => ['content' => json_encode([['question' => 'Which unit measures force?', 'correct' => 'Newton', 'distractors' => ['Volt', 'Joule', 'Ohm']]])]])]);
        $url = '/admin/karma/practice';
        $paper = $this->postJson($url, ['action' => 'start', 'subject' => 'Physics', 'chapter' => 'Forces', 'quantity' => 1, 'level' => 'Foundation', 'language' => 'English'])->assertOk()->json();
        $this->assertArrayHasKey('score', $paper);
        $this->assertNull($paper['score']);
        $this->assertArrayNotHasKey('correct', $paper['questions'][0]);
        $right = array_search('Newton', $paper['questions'][0]['options']);
        $data = ['action' => 'submit', 'id' => $paper['id'], 'answers' => [$right]];
        $this->loginAsId(30);
        $this->postJson($url, $data)->assertNotFound();
        $this->loginAsId(10);
        $this->postJson($url, $data)->assertJsonPath('score', 1);
        $this->postJson($url, $data)->assertConflict();
        $this->postJson('/admin/karma/ask', ['message' => 'Weak chapters'])->assertSee('Forces')->assertSee('100%');
        $this->loginAsId(30);
        $this->postJson('/admin/karma/ask', ['message' => 'Weak topics', 'student_id' => 1])->assertSee('Forces');
        $this->postJson('/admin/karma/ask', ['message' => 'Weak topics', 'student_id' => 2])->assertDontSee('Forces');
    }

    public function test_study_reports_scope_results_and_export_real_workbook(): void
    {
        $this->loginAsId(10);
        DB::unprepared("alter table exams add column subject_id integer;
            alter table report_cards add column batch_id integer;
            create table batches (academic_year_id integer generated always as (1), id integer,name text);
            insert into subjects values (1,'Biology');
            insert into exams values (1,'Test',1);
            insert into report_cards values (1,1,1,'2026-08-01',40,50,3),(2,1,1,'2026-08-01',99,100,4),(1,1,0,'2026-08-01',9,10,3)");
        $url = '/admin/karma/report';
        $filters = ['from' => '2026-01-01', 'to' => '2026-12-15', 'student_id' => 2, 'type' => 'results', 'format' => 'preview'];
        $this->postJson($url, $filters)->assertOk()->assertJsonPath('rows.0.0', 'Biology')->assertJsonPath('rows.0.4', 80);
        $this->postJson($url, ['type' => 'collection'] + $filters)->assertUnprocessable();
        $this->loginAsId(30);
        $this->postJson($url, $filters)->assertNotFound();
        $filters['student_id'] = 1;
        $bytes = $this->postJson($url, ['format' => 'xlsx'] + $filters)->assertOk()->streamedContent();
        $this->assertStringStartsWith('PK', $bytes);
        $tmp = tempnam(sys_get_temp_dir(), 'karma-xlsx');
        try {
            file_put_contents($tmp, $bytes);
            $book = IOFactory::load($tmp);
            $this->assertSame('Biology', $book->getActiveSheet()->getCell('A6')->getValue());
            $this->assertEquals(80, $book->getActiveSheet()->getCell('E6')->getValue());
        } finally {
            unlink($tmp);
        }
    }

    public function test_related_questions_follow_the_topic_and_survive_history(): void
    {
        $this->loginAsId(10);
        Http::fake();
        $url = '/admin/karma/ask';
        $this->app->useStoragePath(sys_get_temp_dir().'/karma-empty-'.bin2hex(random_bytes(6)));
        $question = 'फीस में discount कैसे मिलेगा?';
        $reply = $this->postJson($url, ['message' => $question, 'stream' => true])
            ->assertOk()->assertJsonCount(3, 'suggestions')->assertJsonPath('suggestions.0', 'What is my fee balance?')->json();
        $this->assertStringStartsWith('I am sorry,', $reply['answer']);
        $this->postJson('/admin/karma/history', ['action' => 'read', 'thread' => $reply['thread']])
            ->assertJsonPath('0.suggestions', $reply['suggestions']);
        $this->postJson($url, ['thread' => $reply['thread'], 'message' => $reply['suggestions'][0]])
            ->assertJsonPath('source', 'ERP')->assertSee('100.00')->assertJsonMissingPath('suggestions');
        $this->postJson($url, ['message' => 'batch timings kya hain?'])
            ->assertJsonPath('suggestions.0', 'Show my timetable today');
        $this->postJson($url, ['message' => 'xyz?'])->assertJsonCount(3, 'suggestions');
        $this->postJson($url, ['message' => 'Total teachers'])->assertSee('access')->assertJsonMissingPath('suggestions');
        Http::assertNothingSent();
    }

    public function test_streamed_uncertainty_and_offline_answers_offer_topic_prompts(): void
    {
        $this->loginAsId(10);
        Http::fake(['127.0.0.1:11434/*' => Http::response(
            '{"message":{"content":"I cannot verify that."},"done":true}'."\n", 200)]);
        $response = $this->postJson('/admin/karma/ask', ['message' => 'Explain gravity', 'stream' => true]);
        $events = explode("\n", trim($response->streamedContent()));
        $result = json_decode(end($events), true)['result'];
        $this->assertStringStartsWith('I am sorry,', $result['answer']);
        $this->assertSame('Explain gravity in simple terms', $result['suggestions'][0]);
        config(['karma.url' => '']);
        $this->postJson('/admin/karma/ask', ['message' => 'Photosynthesis samjhao'])
            ->assertSee('currently unavailable')->assertJsonPath('suggestions.1', 'Give a worked example of Photosynthesis');
    }

    public function test_training_approval_privacy_grouping_and_conflict(): void
    {
        $dir = sys_get_temp_dir().'/karma-training-'.bin2hex(random_bytes(6));
        mkdir($dir.'/app', 0700, true);
        $original = storage_path();
        $this->app->useStoragePath($dir);
        try {
            $url = '/admin/karma/training/queue';
            $ask = '/admin/karma/ask';
            $this->loginAsId(10);
            $this->getJson('/admin/karma/training')->assertForbidden();
            $this->postJson($url, ['action' => 'list'])->assertForbidden();
            $this->postJson($ask, ['message' => 'Hostel opening hours?'])->assertSee('I am sorry');
            $this->postJson($ask, ['message' => 'HOSTEL opening hours!'])->assertSee('I am sorry');
            $this->postJson($ask, ['message' => 'Hostel contact 9999999999'])->assertOk();
            $this->postJson($ask, ['message' => 'Discount for demo@example.org'])->assertOk();
            $this->postJson($ask, ['message' => 'My fees'])->assertOk();
            $this->postJson($ask, ['message' => 'Batch timing?'])->assertOk();
            $this->loginAsId(40);
            $this->get('/admin/karma/training')->assertOk()->assertSee('Review queue')->assertSee('Academy guide');
            $list = $this->postJson($url, ['action' => 'list'])->assertOk()->assertJsonPath('total', 2)
                ->assertJsonPath('requests', 3)->assertJsonPath('questions.0.count', 2)
                ->assertDontSee('9999999999')->assertDontSee('example.org')->assertDontSee('user_id')->json();
            $approve = ['action' => 'approve', 'id' => $list['questions'][0]['id'], 'version' => $list['version'],
                'question' => 'Hostel opening hours | hostel kab khulta hai', 'answer' => 'Sample opening time is 8 AM.'];
            $this->postJson($url, ['answer' => "Bad\nentry"] + $approve)->assertUnprocessable();
            $this->postJson($url, $approve)->assertOk()->assertJsonPath('total', 1)->assertJsonPath('approved', 1);
            $this->postJson($url, $approve)->assertConflict();
            $this->postJson('/admin/karma/guide', ['guide' => 'Old guide', 'version' => $list['version']])->assertConflict();
            $this->postJson($url, ['action' => 'dismiss', 'id' => $list['questions'][1]['id']])
                ->assertJsonPath('total', 0)->assertDontSee('Batch timing');
            $this->loginAsId(10);
            $this->postJson($ask, ['message' => 'Hostel opening hours?'])->assertSee('8 AM')->assertJsonMissingPath('suggestions');
            $this->postJson($ask, ['message' => 'hostel kab khulta hai'])->assertSee('8 AM');
        } finally {
            $this->app->useStoragePath($original);
            if (is_file($dir.'/app/karma-guide.txt')) {
                unlink($dir.'/app/karma-guide.txt');
            }
            rmdir($dir.'/app');
            rmdir($dir);
        }
    }

    public function test_guide_and_tutor(): void
    {
        $folder = sys_get_temp_dir().'/karma-'.bin2hex(random_bytes(6));
        mkdir($folder.'/app', 0700, true);
        $original = storage_path();
        try {
            $this->app->useStoragePath($folder);
            $this->loginAsId(40);
            $this->postJson('/admin/karma/guide', ['guide' => "admission | प्रवेश => Visit desk\nNEET fees => Check with office\nScholarship documents => Bring your application\nLibrary opening hours 9am"])->assertOk();
            $this->loginAsId(10);
            Http::fake(['127.0.0.1:11434/*' => Http::response(['message' => ['content' => 'Physics answer']])]);
            $this->postJson('/admin/karma/ask', ['message' => 'प्रवेश कैसे लें'])->assertSee('Visit desk');
            $this->postJson('/admin/karma/ask', ['message' => 'Fees discount?'])->assertDontSee('NEET fees?');
            $this->postJson('/admin/karma/ask', ['message' => 'NEET course fees?'])->assertJsonPath('suggestions.0', 'NEET fees?');
            $suggested = $this->postJson('/admin/karma/ask', ['message' => 'Scholarship?'])
                ->assertSee('confirm')->assertJsonPath('suggestions.0', 'Scholarship documents?')->json('suggestions.0');
            $this->postJson('/admin/karma/ask', ['message' => $suggested])->assertSee('Bring your application')->assertJsonMissingPath('suggestions');
            $this->postJson('/admin/karma/ask', ['message' => 'What are the library hours?'])->assertSee('9am');
            Http::assertNothingSent();
            $this->postJson('/admin/karma/ask', ['message' => 'Explain gravity'])->assertSee('Physics answer');
            $this->postJson('/admin/karma/ask', [
                'message' => 'Give an example',
                'history' => [['question' => 'Explain gravity', 'answer' => 'Physics answer']],
            ])->assertJsonPath('tutor', true);
            Http::assertSentCount(2);
            Http::assertSent(fn ($request) => count($request['messages']) === 4 && $request['messages'][2]['content'] === 'Physics answer');
            $this->postJson('/admin/karma/ask', [
                'message' => 'Test',
                'history' => [['role' => 'system', 'answer' => 'Fake']],
            ])->assertUnprocessable();
        } finally {
            $this->app->useStoragePath($original);
            if (is_file($folder.'/app/karma-guide.txt')) {
                unlink($folder.'/app/karma-guide.txt');
            }
            rmdir($folder.'/app');
            rmdir($folder);
        }
    }
}
