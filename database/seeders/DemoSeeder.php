<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Channel;
use App\Models\Company;
use App\Models\Contact;
use App\Models\CustomField;
use App\Models\Deal;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Message;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Pipeline;
use App\Models\Plan;
use App\Models\PriceList;
use App\Models\Product;
use App\Models\Quote;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CustomFieldService;
use App\Services\DocumentNumber;
use App\Services\RoleProvisioner;
use App\Services\TenantProvisioner;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Tenant::where('slug', 'demo')->exists()) {
            return;
        }

        $plan = Plan::where('code', 'professional')->first();

        $tenant = Tenant::create([
            'name' => 'شركة النيل للتجارة والتوزيع',
            'slug' => 'demo',
            'legal_name' => 'شركة النيل للتجارة والتوزيع ش.م.م',
            'email' => 'info@nile-demo.test',
            'phone' => '0223456789',
            'website' => 'https://nile-demo.test',
            'address' => '١٢ شارع الجمهورية، وسط البلد',
            'city' => 'القاهرة',
            'country' => 'مصر',
            'tax_number' => '512-345-678',
            'currency' => 'EGP',
            'timezone' => 'Africa/Cairo',
            'locale' => 'ar',
            'plan_id' => $plan?->id,
            'status' => 'active',
            'invoice_prefix' => 'INV',
            'quote_prefix' => 'QTN',
            'default_tax_rate' => 14,
        ]);

        app(TenantProvisioner::class)->provision($tenant);
        app(TenantContext::class)->set($tenant);

        $roles = \App\Models\Role::where('tenant_id', $tenant->id)->get()->keyBy('name');

        $owner = $this->user($tenant, 'أحمد المصري', 'owner@demo.test', $roles['owner'] ?? null, 'المدير التنفيذي');
        $manager = $this->user($tenant, 'منى عبد الرحمن', 'manager@demo.test', $roles['manager'] ?? null, 'مدير المبيعات');
        $sales1 = $this->user($tenant, 'كريم الشاذلي', 'sales1@demo.test', $roles['sales'] ?? null, 'مندوب مبيعات');
        $sales2 = $this->user($tenant, 'سارة فؤاد', 'sales2@demo.test', $roles['sales'] ?? null, 'مندوبة مبيعات');
        $support = $this->user($tenant, 'هشام رمضان', 'support@demo.test', $roles['support'] ?? null, 'خدمة العملاء');
        $accountant = $this->user($tenant, 'نهى سليم', 'accountant@demo.test', $roles['accountant'] ?? null, 'محاسب');

        $salesTeam = Team::create(['tenant_id' => $tenant->id, 'name' => 'فريق المبيعات', 'manager_id' => $manager->id, 'description' => 'فريق البيع الميداني']);
        $insideTeam = Team::create(['tenant_id' => $tenant->id, 'name' => 'فريق الدعم', 'manager_id' => $support->id, 'description' => 'خدمة ما بعد البيع']);

        $sales1->update(['team_id' => $salesTeam->id]);
        $sales2->update(['team_id' => $salesTeam->id]);
        $support->update(['team_id' => $insideTeam->id]);
        $manager->update(['team_id' => $salesTeam->id]);
        $accountant->update(['team_id' => $insideTeam->id]);

        $this->customFields($tenant);

        $companies = $this->companies($tenant, [$owner->id, $manager->id, $sales1->id, $sales2->id]);
        $contacts = $this->contacts($tenant, $companies, [$owner->id, $manager->id, $sales1->id, $sales2->id]);

        $this->leads($tenant, [$sales1->id, $sales2->id], $salesTeam->id);
        $this->deals($tenant, $companies, $contacts, [$owner->id, $manager->id, $sales1->id, $sales2->id], $salesTeam->id);
        $this->activities($tenant, $contacts, $companies, [$sales1->id, $sales2->id, $manager->id]);

        $products = $this->products($tenant);
        $this->quotesAndInvoices($tenant, $companies, $contacts, $products, $owner, $accountant);
        $this->whatsApp($tenant, $contacts, $support);
        $this->orders($tenant, $contacts, $products, $sales1);

        app(TenantContext::class)->forget();
    }

    protected function user(Tenant $tenant, string $name, string $email, $role, string $title): User
    {
        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
            'job_title' => $title,
            'locale' => 'ar',
            'is_active' => true,
            'last_login_at' => now()->subDay(),
        ]);

        if ($role) {
            $user->syncRoles([$role]);
        }

        return $user;
    }

    protected function customFields(Tenant $tenant): void
    {
        CustomField::create([
            'tenant_id' => $tenant->id, 'entity' => 'company', 'key' => 'branches',
            'label_ar' => 'عدد الفروع', 'label_en' => 'Branches', 'type' => 'number', 'sort_order' => 1,
        ]);

        CustomField::create([
            'tenant_id' => $tenant->id, 'entity' => 'contact', 'key' => 'preferred_channel',
            'label_ar' => 'قناة التواصل المفضلة', 'label_en' => 'Preferred channel', 'type' => 'select',
            'options' => ['واتساب', 'بريد إلكتروني', 'هاتف'], 'sort_order' => 1,
        ]);

        CustomField::create([
            'tenant_id' => $tenant->id, 'entity' => 'deal', 'key' => 'payment_terms',
            'label_ar' => 'شروط السداد', 'label_en' => 'Payment terms', 'type' => 'text', 'sort_order' => 1,
        ]);
    }

    protected function companies(Tenant $tenant, array $owners): array
    {
        $data = [
            ['شركة الدلتا للأغذية', 'الأغذية والمشروبات', 'القاهرة', '02-23456789', 'sales@delta-food.test'],
            ['مجموعة الأهرام للإنشاءات', 'المقاولات', 'الجيزة', '02-34567890', 'info@ahram-construction.test'],
            ['النور للمستلزمات الطبية', 'الرعاية الصحية', 'الإسكندرية', '03-45678901', 'contact@alnoor-med.test'],
            ['تكنولوجيا المستقبل', 'تقنية المعلومات', 'القاهرة الجديدة', '02-56789012', 'hello@future-tech.test'],
            ['مصنع الشرق للأثاث', 'الأثاث', 'دمياط', '057-2345678', 'sales@sharq-furniture.test'],
            ['البنك التجاري الوطني', 'الخدمات المالية', 'القاهرة', '02-67890123', 'corp@ncb.test'],
            ['مزارع الوادي الأخضر', 'الزراعة', 'الفيوم', '084-2345678', 'info@green-valley.test'],
            ['الوطنية للنقل واللوجستيات', 'النقل', 'بورسعيد', '066-3456789', 'ops@national-log.test'],
            ['صيدليات العزبي', 'الصيدلة', 'القاهرة', '02-78901234', 'b2b@ezaby.test'],
            ['الشرق للطباعة والتغليف', 'التغليف', 'العاشر من رمضان', '055-4567890', 'sales@sharq-print.test'],
            ['مركز القاهرة الطبي', 'الرعاية الصحية', 'القاهرة', '02-89012345', 'info@cairo-med.test'],
            ['العربية للاستثمار العقاري', 'العقارات', 'الإسكندرية', '03-56789012', 'sales@arabia-realestate.test'],
        ];

        $companies = [];
        foreach ($data as $index => $row) {
            $companies[] = Company::create([
                'tenant_id' => $tenant->id,
                'name' => $row[0],
                'industry' => $row[1],
                'city' => $row[2],
                'phone' => $row[3],
                'email' => $row[4],
                'country' => 'مصر',
                'employees_count' => rand(15, 400),
                'annual_revenue' => rand(500000, 20000000),
                'owner_id' => $owners[$index % count($owners)],
                'source' => ['معرض', 'موقع إلكتروني', 'توصية', 'اتصال مباشر'][$index % 4],
                'created_by' => $owners[0],
            ]);
        }

        return $companies;
    }

    protected function contacts(Tenant $tenant, array $companies, array $owners): array
    {
        $names = [
            ['محمود', 'عبد العال', 'مدير المشتريات'], ['ياسمين', 'حسن', 'مدير تسويق'],
            ['عمر', 'السيد', 'المدير المالي'], ['دينا', 'شوقي', 'مدير عمليات'],
            ['طارق', 'مرسي', 'مدير تقنية المعلومات'], ['ريم', 'صلاح', 'مسؤول المشتريات'],
            ['أيمن', 'فتحي', 'مدير المصنع'], ['لمياء', 'كمال', 'مدير الموارد البشرية'],
            ['شريف', 'عبد الحميد', 'مدير تطوير الأعمال'], ['هبة', 'النجار', 'مدير خدمة العملاء'],
            ['بلال', 'الشريف', 'المدير التنفيذي'], ['نور', 'الحديدي', 'مسؤول المشتريات'],
            ['زياد', 'مصطفى', 'مدير المبيعات'], ['ملك', 'إبراهيم', 'مدير المشاريع'],
        ];

        $contacts = [];
        foreach ($names as $index => $name) {
            $company = $companies[$index % count($companies)];
            $contacts[] = Contact::create([
                'tenant_id' => $tenant->id,
                'company_id' => $company->id,
                'first_name' => $name[0],
                'last_name' => $name[1],
                'job_title' => $name[2],
                'email' => 'contact'.$index.'@example.test',
                'phone' => '010'.rand(10000000, 99999999),
                'city' => $company->city,
                'country' => 'مصر',
                'owner_id' => $owners[$index % count($owners)],
                'source' => ['معرض', 'موقع إلكتروني', 'توصية', 'اتصال مباشر'][$index % 4],
                'status' => 'active',
                'created_by' => $owners[0],
            ]);
        }

        return $contacts;
    }

    protected function leads(Tenant $tenant, array $owners, int $teamId): void
    {
        $pipeline = Pipeline::where('type', 'lead')->where('is_default', true)->first();
        $stages = $pipeline?->stages()->orderBy('sort_order')->get() ?? collect();

        $leads = [
            ['مصطفى جابر', 'شركة الأمل للتجارة', 'new', 20, 45000],
            ['فاطمة الزهراء', 'مؤسسة النخبة', 'contacted', 40, 120000],
            ['حسن علي', 'الشركة المصرية للتصدير', 'qualified', 75, 320000],
            ['إيمان سمير', 'مركز السلام الطبي', 'new', 15, 60000],
            ['وليد عبد الله', 'شركة الرواد', 'contacted', 45, 90000],
            ['سلمى يوسف', 'مجموعة الفردوس', 'qualified', 80, 480000],
            ['رامي حسن', 'شركة النيل للأسمدة', 'unqualified', 0, 0],
            ['أميرة صابر', 'مطاعم بيتزا هت', 'new', 25, 75000],
            ['عمرو دياب', 'شركة الصوتيات', 'contacted', 35, 150000],
            ['نجلاء فتحي', 'مستشفى النور', 'qualified', 70, 260000],
        ];

        foreach ($leads as $index => $lead) {
            Lead::create([
                'tenant_id' => $tenant->id,
                'name' => $lead[0],
                'company_name' => $lead[1],
                'email' => 'lead'.$index.'@example.test',
                'phone' => '011'.rand(10000000, 99999999),
                'source' => ['معرض', 'موقع إلكتروني', 'توصية', 'اتصال مباشر'][$index % 4],
                'status' => $lead[2],
                'score' => $lead[3],
                'value' => $lead[4],
                'pipeline_id' => $pipeline?->id,
                'stage_id' => $stages->get(min($index % max($stages->count(), 1), max($stages->count() - 1, 0)))?->id,
                'owner_id' => $owners[$index % count($owners)],
                'team_id' => $teamId,
                'expected_close_date' => now()->addDays(rand(10, 60)),
                'created_by' => $owners[0],
            ]);
        }
    }

    protected function deals(Tenant $tenant, array $companies, array $contacts, array $owners, int $teamId): void
    {
        $pipeline = Pipeline::where('type', 'deal')->where('is_default', true)->first();
        $stages = $pipeline?->stages()->orderBy('sort_order')->get() ?? collect();

        $titles = [
            'توريد معدات مطاعم', 'تجديد أسطول سيارات', 'نظام نقاط بيع', 'توريد مستلزمات طبية',
            'تأثيث فرع جديد', 'تطوير موقع إلكتروني', 'عقد صيانة سنوي', 'توريد أجهزة حاسب',
            'تطبيق موبايل للعملاء', 'توسعة مستودع', 'نظام إدارة موارد', 'توريد مواد تغليف',
            'خدمات تسويق رقمي', 'توريد أثاث مكتبي',
        ];

        foreach ($titles as $index => $title) {
            $stage = $stages->get(min($index % max($stages->count(), 1), max($stages->count() - 1, 0)));
            $status = 'open';
            $wonAt = null;
            $closedAt = null;

            if ($stage?->is_won) {
                $status = 'won';
                $wonAt = now()->subDays(rand(1, 20));
                $closedAt = $wonAt;
            } elseif ($stage?->is_lost) {
                $status = 'lost';
                $closedAt = now()->subDays(rand(1, 20));
            }

            Deal::create([
                'tenant_id' => $tenant->id,
                'title' => $title,
                'company_id' => $companies[$index % count($companies)]->id,
                'contact_id' => $contacts[$index % count($contacts)]->id,
                'pipeline_id' => $pipeline?->id,
                'stage_id' => $stage?->id,
                'value' => rand(5, 90) * 10000,
                'currency' => 'EGP',
                'probability' => $stage?->probability ?? 20,
                'expected_close_date' => now()->addDays(rand(5, 45)),
                'owner_id' => $owners[$index % count($owners)],
                'team_id' => $teamId,
                'source' => ['معرض', 'موقع إلكتروني', 'توصية'][$index % 3],
                'status' => $status,
                'won_at' => $wonAt,
                'closed_at' => $closedAt,
                'lost_reason' => $status === 'lost' ? 'السعر أعلى من الميزانية' : null,
                'sort_order' => $index,
                'created_by' => $owners[0],
            ]);
        }
    }

    protected function activities(Tenant $tenant, array $contacts, array $companies, array $owners): void
    {
        $subjects = [
            ['call', 'متابعة عرض السعر', 'normal', 0],
            ['meeting', 'اجتماع تقديم العرض', 'high', 1],
            ['task', 'إرسال الكتالوج', 'normal', 2],
            ['note', 'العميل يفضل التواصل صباحاً', 'low', 3],
            ['task', 'تحضير عقد التوريد', 'urgent', 4],
            ['call', 'مكالمة تعريفية', 'normal', 5],
            ['meeting', 'زيارة المصنع', 'high', 6],
            ['task', 'متابعة السداد', 'high', 7],
        ];

        foreach ($subjects as $index => $row) {
            $due = now()->addDays($row[3] - 2)->setTime(rand(9, 16), 0);
            Activity::create([
                'tenant_id' => $tenant->id,
                'type' => $row[0],
                'subject' => $row[1],
                'description' => $row[1],
                'activityable_type' => $index % 2 === 0 ? 'contact' : 'company',
                'activityable_id' => $index % 2 === 0 ? $contacts[$index]->id : $companies[$index]->id,
                'due_at' => $due,
                'priority' => $row[2],
                'status' => $index === 3 ? 'completed' : 'pending',
                'completed_at' => $index === 3 ? now() : null,
                'owner_id' => $owners[$index % count($owners)],
                'created_by' => $owners[0],
                'remind_minutes_before' => 30,
                'remind_at' => $due->copy()->subMinutes(30),
            ]);
        }
    }

    protected function products(Tenant $tenant): array
    {
        $rows = [
            ['PRD-001', 'جهاز نقاط بيع', 'أجهزة', 'قطعة', 12500, 9000],
            ['PRD-002', 'طابعة فواتير حرارية', 'أجهزة', 'قطعة', 3200, 2100],
            ['PRD-003', 'قارئ باركود لاسلكي', 'ملحقات', 'قطعة', 1800, 1200],
            ['PRD-004', 'درج نقدية', 'ملحقات', 'قطعة', 2400, 1700],
            ['PRD-005', 'شاشة عرض للعملاء', 'أجهزة', 'قطعة', 4500, 3200],
            ['PRD-006', 'رخصة برنامج المحاسبة - سنوية', 'برمجيات', 'رخصة', 9500, 2000],
            ['PRD-007', 'خدمة التركيب والتدريب', 'خدمات', 'خدمة', 3000, 1500],
            ['PRD-008', 'عقد دعم فني - سنوي', 'خدمات', 'عقد', 15000, 6000],
        ];

        $stock = [24, 40, 65, 12, 8, 999, 999, 999];

        $products = [];
        foreach ($rows as $index => $row) {
            $products[] = Product::create([
                'tenant_id' => $tenant->id,
                'sku' => $row[0],
                'name' => $row[1],
                'category' => $row[2],
                'unit' => $row[3],
                'price' => $row[4],
                'cost' => $row[5],
                'tax_rate' => 14,
                'track_stock' => $stock[$index] < 900,
                'stock_quantity' => $stock[$index] < 900 ? $stock[$index] : 0,
                'reorder_level' => $stock[$index] < 900 ? 10 : 0,
                'is_active' => true,
            ]);
        }

        return $products;
    }

    protected function quotesAndInvoices(Tenant $tenant, array $companies, array $contacts, array $products, User $owner, User $accountant): void
    {
        $numbers = app(DocumentNumber::class);
        $priceList = PriceList::where('is_default', true)->first();

        $statuses = ['draft', 'sent', 'accepted', 'sent', 'accepted'];

        foreach ($statuses as $index => $status) {
            $quote = Quote::create([
                'tenant_id' => $tenant->id,
                'number' => $numbers->next($tenant, 'quote'),
                'company_id' => $companies[$index]->id,
                'contact_id' => $contacts[$index]->id,
                'price_list_id' => $priceList?->id,
                'status' => $status,
                'issue_date' => now()->subDays(20 - $index * 3),
                'valid_until' => now()->addDays(10 + $index),
                'currency' => 'EGP',
                'discount_type' => $index % 2 === 0 ? 'percent' : 'none',
                'discount_value' => $index % 2 === 0 ? 5 : 0,
                'owner_id' => $owner->id,
                'created_by' => $owner->id,
                'notes' => 'الأسعار سارية لمدة أسبوعين من تاريخ العرض.',
                'terms' => 'الدفع 50% مقدماً و50% عند التسليم.',
                'sent_at' => $status !== 'draft' ? now()->subDays(18 - $index * 3) : null,
                'accepted_at' => $status === 'accepted' ? now()->subDays(15 - $index * 3) : null,
            ]);

            foreach (array_slice($products, $index, 3) as $pIndex => $product) {
                $quote->items()->create([
                    'product_id' => $product->id,
                    'description' => $product->name,
                    'quantity' => $pIndex + 1,
                    'unit_price' => $product->price,
                    'discount_percent' => 0,
                    'tax_rate' => 14,
                    'sort_order' => $pIndex + 1,
                ]);
            }

            $quote->recalculate();
        }

        $invoiceStatuses = ['paid', 'partial', 'sent', 'draft'];

        foreach ($invoiceStatuses as $index => $status) {
            $invoice = Invoice::create([
                'tenant_id' => $tenant->id,
                'number' => $numbers->next($tenant, 'invoice'),
                'company_id' => $companies[$index + 2]->id,
                'contact_id' => $contacts[$index + 2]->id,
                'status' => $status === 'paid' || $status === 'partial' ? 'sent' : $status,
                'issue_date' => now()->subDays(25 - $index * 5),
                'due_date' => now()->subDays(5 - $index * 5),
                'currency' => 'EGP',
                'discount_type' => 'none',
                'discount_value' => 0,
                'owner_id' => $accountant->id,
                'created_by' => $accountant->id,
                'notes' => 'يرجى السداد قبل تاريخ الاستحقاق.',
                'terms' => 'تحويل بنكي على حساب الشركة.',
            ]);

            foreach (array_slice($products, $index + 2, 2) as $pIndex => $product) {
                $invoice->items()->create([
                    'product_id' => $product->id,
                    'description' => $product->name,
                    'quantity' => $pIndex + 2,
                    'unit_price' => $product->price,
                    'discount_percent' => 0,
                    'tax_rate' => 14,
                    'sort_order' => $pIndex + 1,
                ]);
            }

            $invoice->recalculate();
            $invoice->refresh();

            if ($status === 'paid') {
                Payment::create([
                    'tenant_id' => $tenant->id,
                    'invoice_id' => $invoice->id,
                    'amount' => $invoice->total,
                    'paid_at' => now()->subDays(10),
                    'method' => 'bank_transfer',
                    'reference' => 'TRX-'.rand(100000, 999999),
                    'created_by' => $accountant->id,
                ]);
            } elseif ($status === 'partial') {
                Payment::create([
                    'tenant_id' => $tenant->id,
                    'invoice_id' => $invoice->id,
                    'amount' => round($invoice->total * 0.4, 2),
                    'paid_at' => now()->subDays(6),
                    'method' => 'cash',
                    'reference' => 'CASH-'.rand(1000, 9999),
                    'created_by' => $accountant->id,
                ]);
            }

            $invoice->refresh();
            $invoice->recalculate();
        }
    }
    protected function whatsApp(Tenant $tenant, array $contacts, User $support): void
    {
        $channel = Channel::create([
            'tenant_id' => $tenant->id,
            'provider' => 'meta_cloud',
            'phone_number_id' => 'demo-phone-number-id',
            'business_account_id' => 'demo-business-account-id',
            'display_phone' => '+201000000000',
            'verify_token' => 'demo-verify-token',
            'status' => 'connected',
            'connected_at' => now(),
        ]);

        $credential = new \App\Models\ChannelCredential(['channel_id' => $channel->id]);
        $credential->storeAccessToken('demo-access-token');
        $credential->save();

        $threads = [
            [0, 'عايز أعرف سعر جهاز نقاط البيع متوفر ولا لأ؟', 'متوفر يا فندم، عندنا 24 جهاز. تحب أبعتلك عرض سعر؟'],
            [1, 'ممكن أعرف ميعاد التسليم لكاميرا؟', 'التسليم خلال 3 أيام عمل من تأكيد الأوردر.'],
            [2, 'ابعتلي كتالوج الطابعات من فضلك', 'تحت أمرك، هبعتهولك على الواتساب حالاً.'],
        ];

        foreach ($threads as $index => [$contactIndex, $inbound, $outbound]) {
            $contact = $contacts[$contactIndex];

            if (empty($contact->whatsapp)) {
                $contact->forceFill(['whatsapp' => $contact->phone, 'mobile' => $contact->phone])->save();
            }

            $conversation = Conversation::create([
                'tenant_id' => $tenant->id,
                'channel_id' => $channel->id,
                'contact_id' => $contact->id,
                'assigned_to' => $support->id,
                'status' => 'open',
                'last_message_at' => now()->subMinutes(30 - $index * 5),
                'last_inbound_at' => now()->subMinutes(35 - $index * 5),
                'unread_count' => $index === 0 ? 1 : 0,
            ]);

            Message::create([
                'tenant_id' => $tenant->id,
                'conversation_id' => $conversation->id,
                'provider_message_id' => 'demo-in-'.$index,
                'direction' => 'inbound',
                'type' => 'text',
                'body' => $inbound,
                'status' => 'delivered',
                'sent_at' => now()->subMinutes(35 - $index * 5),
                'delivered_at' => now()->subMinutes(35 - $index * 5),
            ]);

            Message::create([
                'tenant_id' => $tenant->id,
                'conversation_id' => $conversation->id,
                'provider_message_id' => 'demo-out-'.$index,
                'direction' => 'outbound',
                'type' => 'text',
                'body' => $outbound,
                'status' => 'read',
                'sender_id' => $support->id,
                'sent_at' => now()->subMinutes(30 - $index * 5),
                'delivered_at' => now()->subMinutes(29 - $index * 5),
                'read_at' => now()->subMinutes(28 - $index * 5),
            ]);
        }
    }

    protected function orders(Tenant $tenant, array $contacts, array $products, User $sales): void
    {
        $channel = Channel::query()->first();
        $conversation = $channel
            ? Conversation::query()->where('contact_id', $contacts[0]->id)->first()
            : null;

        $definitions = [
            [
                'contact' => $contacts[0],
                'status' => 'confirmed',
                'source' => 'whatsapp',
                'conversation_id' => $conversation?->id,
                'lines' => [[$products[0], 2, 0], [$products[1], 1, 0]],
                'notes' => 'العميل طلب التركيب مع الجهاز.',
            ],
            [
                'contact' => $contacts[1],
                'status' => 'pending',
                'source' => 'manual',
                'conversation_id' => null,
                'lines' => [[$products[2], 5, 100], [$products[3], 2, 0], [$products[4], 1, 0]],
                'notes' => 'خصم 100 جنيه على إجمالي البند الأول.',
            ],
            [
                'contact' => $contacts[2],
                'status' => 'delivered',
                'source' => 'manual',
                'conversation_id' => null,
                'lines' => [[$products[7], 1, 0]],
                'notes' => null,
            ],
        ];

        $numbers = app(\App\Services\Orders\OrderNumberGenerator::class);
        $calculator = app(\App\Services\Orders\OrderCalculator::class);

        foreach ($definitions as $index => $definition) {
            $rows = [];
            foreach ($definition['lines'] as [$product, $quantity, $discount]) {
                $rows[] = [
                    'unit_price' => (float) $product->price,
                    'quantity' => $quantity,
                    'discount' => $discount,
                    'tax' => 0,
                ];
            }

            $totals = $calculator->calculate($rows, 0, 0);

            $order = Order::create([
                'tenant_id' => $tenant->id,
                'number' => $numbers->generate($tenant),
                'contact_id' => $definition['contact']->id,
                'conversation_id' => $definition['conversation_id'],
                'status' => $definition['status'],
                'source' => $definition['source'],
                'currency' => 'EGP',
                'subtotal' => $totals['subtotal'],
                'discount_total' => $totals['discount_total'],
                'shipping_total' => 0,
                'tax_total' => $totals['tax_total'],
                'grand_total' => $totals['grand_total'],
                'created_by' => $sales->id,
                'assigned_to' => $sales->id,
                'notes' => $definition['notes'],
            ]);

            foreach ($definition['lines'] as [$product, $quantity, $discount]) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'unit_price' => $product->price,
                    'quantity' => $quantity,
                    'discount' => $discount,
                    'tax' => 0,
                    'total' => $calculator->lineTotal((float) $product->price, $quantity, $discount, 0),
                ]);
            }

            OrderStatusHistory::create([
                'tenant_id' => $tenant->id,
                'order_id' => $order->id,
                'old_status' => null,
                'new_status' => $definition['status'],
                'changed_by' => $sales->id,
            ]);
        }
    }
}
