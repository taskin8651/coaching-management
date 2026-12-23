<?php

namespace App\Services;

use Illuminate\Support\Str;

// Shared by chat and the admin browser. Only route to registered, permission-checked readers.
final class KarmaQuestions
{
    private const EXAMPLES = [
        'today' => 'Which subjects do I have today?|mera aaj kon subject k class h|aaj kya padhaya jayega|aaj konsi class hai|आज कौन सा विषय पढ़ाया जाएगा',
        'tomorrow' => 'What classes do I have tomorrow?|kal kya padhna hai|kal kaun si class hogi|कल कौन सी क्लास है',
        'next_class' => 'When is my next lecture?|agla period kitne baje hai|meri agli class kab hai|मेरी अगली क्लास कब है',
        'holiday' => 'Is the academy closed tomorrow?|kal chutti hai kya|कल छुट्टी है क्या',
        'holiday_today' => 'Is today a holiday?|aaj coaching band hai kya|आज छुट्टी है क्या',
        'materials' => 'Where are my study notes?|mere notes dikhao|study material kaha milega|मेरे नोट्स दिखाओ',
        'mentor' => 'What should I revise first?|mujhe pehle kya padhna chahiye|पहले क्या पढ़ूं',
        'plan' => 'Make me a weekly study plan|hafte ka study plan banao|इस हफ्ते की पढ़ाई का प्लान बनाओ',
        'fees' => 'How much do I still owe?|meri kitni fees baki hai|maine kitni fees jama ki hai|meri fees kitni paid hai|मेरी कितनी फीस बाकी है|मैंने कितनी फीस जमा की है',
        'installment' => 'When is my next payment due?|agli kist kab bharni hai|fees kab tak deni hai|अगली किस्त कब देनी है',
        'attendance' => 'What is my attendance this month?|meri attendance kitni hai|meri attandance kitni h|is mahine kitne din absent tha|इस महीने मेरी हाजिरी कितनी है',
        'attendance_today' => 'Was I marked present today?|aaj meri attendance lagi kya|aaj mai present hu ya absent|आज मेरी हाजिरी लगी क्या',
        'attendance_last' => 'How often did I attend last month?|pichle mahine meri attendance kitni thi|पिछले महीने मेरी उपस्थिति कितनी थी',
        'attendance_yesterday' => 'Was I present yesterday?|kal meri attendance lagi thi kya|कल मेरी हाजिरी लगी थी क्या',
        'attendance_trend' => 'Compare my attendance for the last 3 months|pichle 3 mahine ki meri attendance|पिछले 3 महीने की मेरी उपस्थिति',
        'marks_trend' => 'Compare my marks for the last 3 months|pichle 3 mahine ke mere marks|पिछले 3 महीने के मेरे अंक',
        'payment_trend' => 'Show my payments for the last 3 months|pichle 3 mahine me maine kitni fees di|पिछले 3 महीने में मैंने कितनी फीस दी',
        'result' => 'How did I score in my last exam?|mere last test me kitne number aaye|mera report card dikhao|मेरे कितने नंबर आए',
        'exam' => 'When is my next test?|mera agla test kab hai|next paper kab h|मेरी अगली परीक्षा कब है',
        'homework' => 'What homework do I have?|aaj kya homework mila hai|kya homework karna hai|आज क्या होमवर्क मिला है',
        'notices' => 'Any new announcements?|koi naya notice hai|नई सूचना दिखाओ',
        'progress' => 'How am I doing in my studies?|meri padhai kaisi chal rahi hai|मेरी पढ़ाई कैसी चल रही है',
        'chapters' => 'Which chapters need more practice?|mere konse chapter weak hai|मेरे कमजोर अध्याय कौन से हैं',
        'course_fees' => 'How much does each course cost?|sabhi course ki fees dikhao|कोर्स की फीस कितनी है',
        'courses' => 'What courses are available and how long are they?|kaun kaun se course hai|mere course ki duration kya hai|कौन से कोर्स उपलब्ध हैं',
        'batches' => 'What are the batch timings?|batch kitne baje chalu hota hai|mere batch ka time kya hai|बैच का समय क्या है',
        'subjects' => 'What subjects are taught in my batch?|mere subjects kya hai|mere batch me kon kon se subject hai|मेरे बैच में कौन से विषय हैं',
        'branches' => 'Where are the academy branches?|coaching ki branch kaha kaha hai|कोचिंग की शाखाएं कहाँ हैं',
        'structures' => 'Show active fee structures|fees ka structure dikhao|फीस का ढांचा दिखाओ',
        'teacher_batches' => 'Which batches do I teach?|mujhe kaun se batch mile hai|मेरे जिम्मे कौन से बैच हैं',
        'students' => 'How many students are enrolled?|coaching me kitne bachche hai|कुल कितने विद्यार्थी हैं',
        'collection' => 'How much have we collected this month?|is mahine kitni fees jama hui|इस महीने कितनी फीस जमा हुई',
        'collection_today' => 'How much did we collect today?|aaj kitna collection hua|आज कितना कलेक्शन हुआ',
        'collection_last' => 'How much did we collect last month?|pichle mahine kitna collection hua|पिछले महीने कितना कलेक्शन हुआ',
        'collection_trend' => 'Show the last 6 months of collections|pichle 6 mahine ka collection|पिछले 6 महीने का कलेक्शन',
        'outstanding' => 'How much is outstanding across all branches?|sab students ki kitni fees baaki hai|सभी छात्रों की कितनी फीस बाकी है',
        'expenses' => 'How much did we spend this month?|is mahine kitna kharcha hua|इस महीने कितना खर्च हुआ',
        'salary' => 'How much salary was paid this month?|is mahine kitni salary di|इस महीने कितना वेतन दिया',
        'refunds' => 'How much was refunded this month?|is mahine kitna refund hua|इस महीने कितना रिफंड हुआ',
        'leads' => 'How many new enquiries today?|aaj kitni enquiry aayi|आज कितनी पूछताछ हुई',
        'stock' => 'Which items are running low?|kiska stock kam hai|किस सामान का स्टॉक कम है',
        'cash_flow' => 'Show this month’s cash flow|is mahine ka cash flow|इस महीने का कैश फ्लो',
        'batch_attendance' => 'Which batch has the lowest attendance this month?|kis batch ki attendance sabse kam hai|किस बैच की उपस्थिति सबसे कम है',
        'strength' => 'How many students are in each batch?|har batch me kitne bache hai|हर बैच में कितने बच्चे हैं',
        'absences' => 'Who was absent today?|aaj kon kon nahi aaya|आज कौन नहीं आया',
        'highest_dues' => 'Which students owe the most?|sabse jyada fees kiski baki hai|सबसे ज्यादा फीस किसकी बाकी है',
        'teacher_load' => 'How many classes does each teacher have today?|aaj kis teacher ki kitni class hai|आज किस शिक्षक की कितनी क्लास हैं',
        'branch_income' => 'Which branch collected the most this month?|is mahine kis branch ka collection sabse jyada hai|इस महीने किस शाखा में सबसे ज्यादा फीस जमा हुई',
        'new_admissions' => 'Show daily admissions this month|is mahine roj kitne admission hue|इस महीने रोज कितने दाखिले हुए',
    ];

    private const MORE = [
        'today' => 'Aaj mera kya hai|aaj class kitne baje se hai|aaj kya kya padhna hai|aaj kiski class hai|aaj ka routine|aaj class hai ya nahi|aaj meri class kis room me hai|what time do my classes start today|where is my class today|my classes today|आज मेरी क्लास कितने बजे है|आज कौन कौन सी क्लास है|आज मेरी कक्षा किस कमरे में है',
        'tomorrow' => 'Kal ka routine|kal meri class kitne baje hai|kal ka schedule|kal kya padhaya jayega|kal class hai ya nahi|what time is class tomorrow|which room tomorrow|कल का टाइम टेबल|कल क्लास कितने बजे है',
        'next_class' => 'Next class kab se hai|ab meri konsi class hai|agli class ka time|what is my next subject|where is my next class|अगला पीरियड कब है',
        'today_teacher' => 'Who is teaching me today|aaj kaun padhayega|aaj kis sir ki class hai|aaj meri class kaun lega|aaj ke teacher ka naam|आज कौन पढ़ाएगा|आज किस टीचर की क्लास है',
        'tomorrow_teacher' => 'Who will teach tomorrow|kal kaun padhayega|kal kis sir ki class hai|कल कौन पढ़ाएगा',
        'next_teacher' => 'Who teaches my next class|agli class kaun lega|next class kis sir ki hai|अगली क्लास कौन लेगा',
        'holiday' => 'Kal academy open hai kya|kal coaching khuli hai|tomorrow holiday or working day|कल कोचिंग बंद है क्या',
        'holiday_today' => 'Aaj chhutti hai ya nahi|aaj coaching open hai|is coaching closed today|आज कोचिंग खुली है क्या',
        'fees' => 'How much have I paid|how much do I have left to pay|what is my fee balance|my pending fees|my paid fees|how much is pending for my child|mere bachche ki fees kitni baki hai|mera kitna paisa baki hai|mujhe kitni fees bharni hai|meri kitni fees reh gayi hai|meri fees me kitna baki hai|meri fees clear hai kya|mera fee status|meri fees ka balance|kitna fees jama kar chuka hu|meri fees kitni jama hui hai|meri fees kitni baki hai|मेरी फीस कितनी जमा हुई है|मुझे कितने पैसे देने बाकी हैं|मेरे बच्चे की कितनी फीस बाकी है',
        'installment' => 'My next due date|when do I need to pay fees|how much is my next installment|fees ki last date kya hai|meri fees ki due date|agli kist kitne ki hai|fees bharne ki last date|fees kab jama karni hai|मेरी फीस की आखिरी तारीख क्या है|अगली किस्त कितने की है',
        'attendance' => 'How many days have I missed this month|my monthly attendance percentage|how is my child’s attendance this month|meri kitni attendance hai|meri attendance percentage kya hai|is mahine mai kitne din aaya|meri kitni chutti hui|mere bachche ki attendance|मेरी हाजिरी बताओ|इस महीने मैं कितने दिन उपस्थित था',
        'attendance_today' => 'Am I present today|did I attend today|was my child present today|aaj mai absent tha kya|aaj absent hu kya|aaj meri hajri lagi hai|aaj attendance lagi hai ya nahi|aaj mera bachcha aaya tha kya|क्या आज मैं उपस्थित था|आज मेरा बच्चा आया था क्या',
        'attendance_yesterday' => 'Did I attend yesterday|kal mai present tha ya absent|kal main aaya tha kya|कल मैं उपस्थित था क्या',
        'attendance_last' => 'Last month attendance percentage|pichle month mai kitne din absent tha|पिछले महीने कितने दिन गैरहाजिर था',
        'result' => 'My latest marks|show my child’s report card|how much did I get in my last test|mere kitne marks aaye|last exam ka result kya hai|mera percentage kya aaya|bachche ka result dikhao|मेरी मार्कशीट दिखाओ|पिछली परीक्षा में मेरे कितने अंक आए',
        'exam' => 'Next exam date|when is my paper|show upcoming exams|exam ka timetable dikhao|test kis din hai|mera paper kab hai|agla test kis subject ka hai|अगला टेस्ट कब है|मेरी परीक्षा की तारीख क्या है',
        'homework' => 'Show my assignments|what is my homework for today|homework kab tak submit karna hai|aaj ka hw kya hai|sir ne kya homework diya|ghar pe kya karna hai|assignment ki last date|होमवर्क कब तक देना है|आज का गृहकार्य क्या है',
        'notices' => 'Show latest notices|any updates from coaching|academy announcements|koi nayi suchna hai|aaj ka notice dikhao|koi announcement hai kya|नया नोटिस आया है क्या',
        'materials' => 'Show my study material|where can I get notes|mere batch ke notes|mujhe notes chahiye|पढ़ाई की सामग्री कहाँ मिलेगी',
        'mentor' => 'Give me study advice|aaj kya revise karu|padhai kaise sudharu|मुझे पढ़ाई की सलाह दो',
        'plan' => 'Create a plan for this week|7 din ka study plan banao|weekly revision plan|सात दिन की पढ़ाई की योजना बनाओ',
        'progress' => 'My academic progress|am I improving|mere marks improve ho rahe hai kya|mera performance kaisa hai|मेरे अंक सुधर रहे हैं क्या',
        'chapters' => 'What are my weak topics|what should I practise more|kis chapter me mai weak hu|mere weak topics dikhao|किस अध्याय में ज्यादा अभ्यास करूं',
        'subjects' => 'List my subjects|mere batch ke subject|mujhe kya kya padhaya jata hai|मेरे विषय बताओ',
        'batches' => 'Show my batch timing|my batch details|meri batch ka time|mera batch kaunsa hai|मेरा बैच कौन सा है',
        'courses' => 'List all courses|what course am I enrolled in|mera course konsa hai|kaun se courses available hai|मेरा कोर्स कौन सा है',
        'branches' => 'List all branches|branch kis city me hai|sabhi branch ke naam|सभी शाखाओं के नाम',
        'structures' => 'List current fee structures|active fees structure|सक्रिय फीस संरचना',
        'teacher_batches' => 'My assigned batches|which batches are assigned to me|mai kis batch ko padhata hu|mujhe konse batch assign hue hai|मुझे कौन से बैच मिले हैं',
        'students' => 'Total students|students kitne hai|academy me kitne student hai|total bachche kitne hai|कुल कितने बच्चे हैं',
        'strength' => 'Batch wise student count|batch strength|kis batch me kitne students hai|बैच के हिसाब से छात्रों की संख्या',
        'absences' => 'List absent students today|aaj kaun absent hai|aaj kaun kaun absent hai|aaj kitne bachche nahi aaye|आज कौन कौन अनुपस्थित है|आज कौन से बच्चे नहीं आए',
        'highest_dues' => 'Top 10 pending fees|sabse zyada fees kis student ki baki hai|सबसे ज्यादा बकाया किसका है',
        'teacher_load' => 'Teacher wise class count today|kal kis teacher ki kitni classes hai|who has the most classes today|कल किस टीचर की कितनी क्लास हैं',
        'branch_income' => 'Compare branch collections|branch wise collection today|aaj kis branch me kitna paisa aaya|आज किस शाखा में कितनी फीस आई',
        'new_admissions' => 'How many new admissions today|aaj kitne naye admission hue|is mahine kitne admission hue|आज कितने एडमिशन हुए',
        'outstanding' => 'Total outstanding fees|how much do all students owe|total kitni fees baki hai|sabhi branches ki pending fees|कुल कितनी फीस बकाया है',
        'collection' => 'Monthly fee collection|is month kitna paisa aaya|is mahine ka total collection|इस महीने कुल कितनी फीस मिली',
        'collection_today' => 'Today fee collection|aaj kitni fees aayi|aaj total kitne paise aaye|आज कुल कितनी फीस आई',
        'collection_last' => 'Last month fee collection|pichle mahine kitni fees aayi|पिछले महीने कितनी फीस मिली',
        'collection_trend' => 'Last six months fee collection|6 mahine ki collection report|पिछले छह महीने की फीस वसूली',
        'cash_flow' => 'Compare net cash flow|kharch ke baad kitna paisa bacha|इस महीने खर्च के बाद कितना बचा',
        'batch_attendance' => 'Lowest batch attendance|sabse kam attendance kis batch ki hai|सबसे कम हाजिरी किस बैच में है',
        'best_batch' => 'Highest batch attendance this month|sabse jyada attendance kis batch ki hai|किस बैच की हाजिरी सबसे ज्यादा है',
        'admissions_year' => 'Compare admissions with last year|last year aur is year ke admission compare karo|पिछले साल और इस साल के दाखिले की तुलना',
        'stock' => 'Show low stock items|kaun sa saman khatam hone wala hai|स्टॉक में क्या कम है',
        'leads' => 'New leads today|aaj kitni inquiry hui|आज कितनी नई पूछताछ हुई',
        'expenses' => 'Monthly expenses|is month kitna kharch hua|इस माह कितना खर्च हुआ',
        'salary' => 'Total salary paid this month|is mahine salary me kitna gaya|इस महीने कुल कितना वेतन दिया गया',
        'refunds' => 'Refund amount this month|is mahine kitna paisa wapas kiya|इस महीने कितने पैसे लौटाए',
    ];

    // Keep a single definition for each parameterized report and its supported phrases.
    public static function variants(): array
    {
        static $rows;
        if (isset($rows)) {
            return $rows;
        }
        $rows = [];
        $subjects = [
            'maths'=>'गणित', 'physics'=>'भौतिकी', 'chemistry'=>'रसायन विज्ञान', 'biology'=>'जीव विज्ञान',
            'science'=>'विज्ञान', 'english'=>'अंग्रेजी', 'hindi'=>'हिंदी', 'social science'=>'सामाजिक विज्ञान',
            'history'=>'इतिहास', 'geography'=>'भूगोल', 'civics'=>'नागरिक शास्त्र', 'economics'=>'अर्थशास्त्र',
            'accounts'=>'अकाउंट्स', 'accountancy'=>'लेखाशास्त्र', 'business studies'=>'व्यावसायिक अध्ययन',
            'computer science'=>'कंप्यूटर विज्ञान', 'computer'=>'कंप्यूटर', 'sanskrit'=>'संस्कृत',
            'gujarati'=>'गुजराती', 'botany'=>'वनस्पति विज्ञान', 'zoology'=>'प्राणी विज्ञान',
            'political science'=>'राजनीति विज्ञान', 'statistics'=>'सांख्यिकी', 'psychology'=>'मनोविज्ञान',
        ];
        foreach ($subjects as $subject => $hi) {
            $slug = str_replace(' ', '_', $subject);
            $rows['faculty_'.$slug] = [Str::title($subject).' · Teacher', 'My subject teacher '.$subject, [
                "Who teaches me $subject?", "Who is my $subject teacher?", "$subject kon padhata hai",
                "mere $subject ke teacher kaun hai", "$subject kis sir ki hai", "$subject ki maam ka naam",
                "$hi कौन पढ़ाता है", "$hi के शिक्षक कौन हैं", "$subject teacher name",
            ]];
            $rows['notes_'.$slug] = [Str::title($subject).' · Study materials', 'My study materials '.$subject, [
                "Show my $subject notes", "$subject notes", "$subject ke notes chahiye", "$subject ka study material",
                "Where can I find $subject notes?", "$subject ki pdf kaha milegi", "$hi के नोट्स दिखाओ", "$hi की अध्ययन सामग्री",
            ]];
        }
        foreach (['today'=>['aaj','आज'], 'yesterday'=>['beete kal','बीते कल'],
            'this month'=>['is mahine','इस महीने'], 'last month'=>['pichle mahine','पिछले महीने']] as $period => [$hinglish,$hi]) {
            $slug = str_replace(' ', '_', $period);
            foreach ([
                'expenses'=>['Expenses','kitna kharch hua','कितना खर्च हुआ'],
                'salary'=>['Salary paid','kitni salary di','कितना वेतन दिया'],
                'refunds'=>['Total refunds','kitna refund hua','कितना रिफंड हुआ'],
                'leads'=>['New enquiries','kitni enquiry aayi','कितनी पूछताछ हुई'],
                'collection'=>['Fee collection','kitni fees jama hui','कितनी फीस जमा हुई'],
            ] as $kind=>[$report,$phrase,$hindi]) {
                if (($kind==='leads' && $slug==='today') || ($kind==='collection' && $slug!=='yesterday')
                    || ($slug==='this_month' && $kind!=='leads')) {
                    continue;
                }
                $rows[$kind.'_'.$slug] = ["$report · $period", "$report $period", [
                    "$report $period", "$period $report", "$hinglish $phrase", "$hi $hindi",
                ]];
            }
        }
        foreach (range(1,12) as $months) {
            foreach (['attendance'=>['Attendance','attendance','उपस्थिति'], 'marks'=>['Marks','marks','अंक'],
                'payment'=>['Fee payments','fees payment','फीस भुगतान'], 'collection'=>['Collection','fee collection','कलेक्शन']] as $type=>[$label,$hinglish,$hi]) {
                $admin = $type==='collection';
                $key = $months===($admin ? 6 : 3) ? $type.'_trend' : $type.'_trend_'.$months;
                $period = $months===1 ? 'last month' : "last $months months";
                $prefix = $admin ? '' : 'My ';
                if ($months===1 && $type==='attendance') {
                    continue;
                }
                $prompt = $admin ? "Last $months months collection" : "My $label last $months months";
                $rows[$key] = ["$label · ".ucfirst($period), $prompt, [
                    "$prefix$label $period", "$period $prefix$label", "pichle $months mahine ka $hinglish",
                    "$months mahine ka $hinglish dikhao", "पिछले $months महीने का $hi",
                ]];
            }
        }
        return $rows;
    }

    public static function examples(): array
    {
        static $examples;
        if (isset($examples)) {
            return $examples;
        }
        $examples = array_map(fn ($line) => explode('|', $line), self::EXAMPLES);
        foreach (KarmaRecords::countSources() as $key => [, $prompt]) {
            $name = Str::after($prompt, 'Count module ');
            $plural = Str::plural($name);
            $examples[$key] = ["How many $name records are there?", "Total $name records", "$name ke kitne record hai",
                "$name के कुल कितने रिकॉर्ड हैं", $name==='student' ? 'Student records kitne hai' : "$plural kitne hai",
                "kitne $plural registered hai", "ERP me total kitne $plural hai",
                "Show the number of $name records", "$name records ki sankhya", "कुल कितने $name रिकॉर्ड हैं", "How many $plural are registered?"];
        }
        for ($i = 1; $i <= 12; $i++) {
            $n = $i.([1=>'st',2=>'nd',3=>'rd'][$i] ?? 'th');
            $examples['grade_fee_'.$i] = ["What are the fees for Class $i?", "$n k fees", "$n ki fees kitni hai",
                "class $i ka fees kya hai", "$n ka fee structure", "कक्षा $i की फीस कितनी है", "$i वीं की फीस"];
            $examples['subjects'][] = "$n me kon kon se subject hai";
            $examples['batches'][] = "$n ka batch kab hai";
            $examples['strength'][] = "$n me kitne bachche hai";
        }
        foreach (self::MORE as $key => $line) {
            $examples[$key] = array_merge($examples[$key] ?? [], explode('|', $line));
        }
        foreach (self::variants() as $key => [, , $phrases]) {
            $examples[$key] = array_merge($examples[$key] ?? [], $phrases);
        }
        $hindi = [1=>'पहली','दूसरी','तीसरी','चौथी','पांचवीं','छठी','सातवीं','आठवीं','नौवीं','दसवीं','ग्यारहवीं','बारहवीं'];
        $ordinal = [1=>'first','second','third','fourth','fifth','sixth','seventh','eighth','ninth','tenth','eleventh','twelfth'];
        foreach ($hindi as $i => $name) {
            $n = $i.([1=>'st',2=>'nd',3=>'rd'][$i] ?? 'th');
            $examples['grade_fee_'.$i] = array_merge($examples['grade_fee_'.$i], [
                "class $i ka kitna lagega", "$n ka kitna lagega", "$n me kitna paisa lagega", "class $i ki fees",
                "$n ka charge kya hai", "$n ka fees kitna hai", "$n ki total fees kya hai", "class $i fees kitni hai",
                "class $i ki coaching ka kharcha", "How much does class $i cost?", "Cost of grade $i tuition",
                "What is the tuition fee for $ordinal[$i] grade?", "$ordinal[$i] class fees",
                "$name की फीस कितनी है", "$name की फीस", "$name में कितना खर्च आएगा", "$i वीं का शुल्क कितना है",
            ]);
            $examples['subjects'][] = "कक्षा $i में कौन कौन से विषय हैं";
            $examples['subjects'][] = "Which subjects are taught in class $i?";
            $examples['batches'][] = "कक्षा $i का बैच कितने बजे है";
            $examples['batches'][] = "When does class $i batch start?";
            $examples['strength'][] = "कक्षा $i में कितने विद्यार्थी हैं";
            $examples['absences'][] = "aaj $n me kaun absent hai";
            $examples['absences'][] = "आज कक्षा $i में कौन नहीं आया";
            $examples['courses'][] = "class $i ka course kitne time ka hai";
            foreach (['CBSE','ICSE','GSEB','NIOS'] as $board) {
                $examples['course_fees'][] = "$n $board ki fees kitni hai";
                $examples['course_fees'][] = "How much does $board class $i cost?";
                $examples['subjects'][] = "Class $i $board subjects";
                $examples['batches'][] = "$n $board ka batch kab hai";
                $examples['strength'][] = "$n $board me kitne students hai";
                $examples['absences'][] = "Who is absent in class $i $board today?";
            }
        }
        foreach (['NEET','JEE','Commerce','Humanities'] as $track) {
            $examples['course_fees'][] = "$track ka kitna lagega";
            $examples['course_fees'][] = "$track batch ki fees kitni hai";
            $examples['batches'][] = "$track ki batch timing kya hai";
            $examples['subjects'][] = "$track me kaun se subjects padhate hai";
            $examples['subjects'][] = "Which subjects are taught in $track?";
            $examples['courses'][] = "$track course ki duration kitni hai";
            $examples['strength'][] = "$track me kitne bachche hai";
            $examples['absences'][] = "aaj $track me kaun absent hai";
            foreach (['morning','evening'] as $slot) {
                $examples['course_fees'][] = "$track $slot batch ka kitna lagega";
                $examples['batches'][] = "$track $slot batch kitne baje hai";
                $examples['strength'][] = "How many students are in the $track $slot batch?";
            }
        }
        foreach (['today'=>'aaj','tomorrow'=>'kal'] as $when => $day) {
            foreach (['','meri'] as $who) {
                foreach (['kon sa subject hai','kya class hai','class kitne baje hai','kya padhna hai','kis subject ki class hai','kon kon si class hai'] as $what) {
                    $who = !$who ? '' : (str_starts_with($what, 'kon sa') || str_starts_with($what, 'kya padhna') ? 'mera' : 'meri');
                    $examples[$when][] = trim("$who $day $what");
                    $examples[$when][] = trim("$day ".trim("$who $what"));
                }
            }
        }
        foreach ($examples as $key => $phrases) {
            $examples[$key] = array_values(array_unique($phrases));
        }
        return $examples;
    }

    public static function key(string $question): string
    {
        $q = strtr(KarmaGuide::normalize($question), ['०'=>'0','१'=>'1','२'=>'2','३'=>'3','४'=>'4','५'=>'5','६'=>'6','७'=>'7','८'=>'8','९'=>'9']);
        $q = preg_replace('/^(?:(?:please|pls|plz|mujhe|sir|can you|could you|कृपया) )+| (?:please|pls|plz|bata do|bta do|batao|btao|बताओ)$/u', '', $q);
        // Only collapse whole-word equivalents. Keep grades, names, dates and balance qualifiers intact.
        $q = preg_replace('/\b(class|grade|std)(?=\d)/u', '$1 ', $q);
        $q = preg_replace('/\b(?:koun|kaun|kon)\s?si\b/u', 'kon si', $q);
        $q = preg_replace('/\b(?:koun|kaun|kon)\s?sa\b/u', 'kon sa', $q);
        $q = preg_replace('/\b(?:koun|kaun|kon)\s?se\b/u', 'kon se', $q);
        $q = preg_replace('/\b(?:attendence|attandance|attandence|atendance|hajri|hazri)\b/u', 'attendance', $q);
        $q = preg_replace('/\b(?:fee|feez|fees|fis)\b/u', 'fees', $q);
        $q = preg_replace('/\b(?:math|mathematics)\b/u', 'maths', $q);
        $q = preg_replace('/\b(?:kitna|kitnaa|kitne|kitni|kitnee|ktni|ktna)\b/u', 'kitni', $q);
        $q = preg_replace('/\b(?:mein|mai|main|me)\b/u', 'me', $q);
        $q = preg_replace('/\b(?:k|ka|ke|ki)\b/u', 'ki', $q);
        $q = preg_replace('/\b(?:mera|meri|mere)\b/u', 'meri', $q);
        $q = preg_replace('/\b(?:aaj|aj|today)\b/u', 'today', $q);
        $q = preg_replace('/\b(?:plz|pls|please|btao|batao|bta do|bata do|dikhao|hai|hain|h|he)\s*$/u', '', $q);
        $q = trim(preg_replace('/(?: है| हैं| बताओ| दिखाओ)$/u', '', $q));
        return strtr(' '.$q.' ', [' hain '=>' hai ', ' h '=>' hai ', ' kaun '=>' kon ', ' mein '=>' me ',
            ' baaki '=>' baki ', ' attandance '=>' attendance ', ' attendence '=>' attendance ', ' bachche '=>' bache ']);
    }

    public static function match(string $question): ?string
    {
        static $index;
        if (!isset($index)) {
            $index = [];
            foreach (self::examples() as $intent => $phrases) {
                foreach ($phrases as $phrase) {
                    $index[self::key($phrase)] = $intent;
                }
            }
        }
        return $index[self::key($question)] ?? null;
    }
}
