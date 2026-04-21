<?php
require_once __DIR__ . '/../config.php';

echo "Seeding mock data...\n";

$modules = [
    ['id' => 'm7', 'course_id' => 'c3', 'title' => 'Scaffolding Safety Fundamentals', 'title_hi' => 'स्कैफोल्डिंग सुरक्षा मूल बातें', 'description' => 'Types of scaffolds, load capacity, and safety requirements.', 'order_index' => '0', 'is_locked_by_default' => 'false', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'm8', 'course_id' => 'c3', 'title' => 'Fall Protection Systems', 'title_hi' => 'गिरावट सुरक्षा प्रणालियाँ', 'description' => 'Harness systems, guardrails, and safety nets.', 'order_index' => '1', 'is_locked_by_default' => 'true', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'm9', 'course_id' => 'c3', 'title' => 'Site Inspection & Compliance', 'title_hi' => 'साइट निरीक्षण और अनुपालन', 'description' => 'Inspection checklists and regulatory compliance.', 'order_index' => '2', 'is_locked_by_default' => 'true', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'm10', 'course_id' => 'c4', 'title' => 'Electrical Hazard Identification', 'title_hi' => 'विद्युत खतरे की पहचान', 'description' => 'Identifying electrical hazards in the workplace.', 'order_index' => '0', 'is_locked_by_default' => 'false', 'created_at' => '2024-03-01 10:00:00'],
    ['id' => 'm11', 'course_id' => 'c4', 'title' => 'Lockout/Tagout (LOTO)', 'title_hi' => 'लॉकआउट/टैगआउट (LOTO)', 'description' => 'Energy isolation and LOTO procedures.', 'order_index' => '1', 'is_locked_by_default' => 'true', 'created_at' => '2024-03-01 10:00:00'],
    ['id' => 'm12', 'course_id' => 'c4', 'title' => 'Arc Flash Protection', 'title_hi' => 'आर्क फ्लैश सुरक्षा', 'description' => 'Arc flash analysis, PPE selection, and NFPA 70E.', 'order_index' => '2', 'is_locked_by_default' => 'true', 'created_at' => '2024-03-01 10:00:00'],
    ['id' => 'm13', 'course_id' => 'c5', 'title' => 'CPR & Basic Life Support', 'title_hi' => 'सीपीआर और बुनियादी जीवन सहायता', 'description' => 'Hands-on CPR techniques and AED usage.', 'order_index' => '0', 'is_locked_by_default' => 'false', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'm14', 'course_id' => 'c5', 'title' => 'Wound & Fracture Management', 'title_hi' => 'घाव और फ्रैक्चर प्रबंधन', 'description' => 'Treating wounds, burns, and fractures.', 'order_index' => '1', 'is_locked_by_default' => 'true', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'm15', 'course_id' => 'c5', 'title' => 'Emergency Evacuation Planning', 'title_hi' => 'आपातकालीन निकासी योजना', 'description' => 'Creating and executing evacuation plans.', 'order_index' => '2', 'is_locked_by_default' => 'true', 'created_at' => '2024-03-15 10:00:00'],
];

foreach ($modules as $m) {
    $existing = $db->getById('modules', $m['id']);
    if (!$existing) {
        $db->insert('modules', $m);
        echo "  Added module: {$m['title']}\n";
    }
}

$lessons = [
    ['id' => 'l6', 'module_id' => 'm3', 'title' => 'HIRA Methodology', 'title_hi' => 'HIRA पद्धति', 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'video_type' => 'youtube', 'pdf_url' => '', 'duration_minutes' => '20', 'order_index' => '0', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'l7', 'module_id' => 'm3', 'title' => 'Safety Audit Process', 'title_hi' => 'सुरक्षा ऑडिट प्रक्रिया', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '25', 'order_index' => '1', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'l8', 'module_id' => 'm4', 'title' => 'Understanding Fire Triangle', 'title_hi' => 'फायर ट्राइएंगल को समझना', 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'video_type' => 'youtube', 'pdf_url' => '', 'duration_minutes' => '15', 'order_index' => '0', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'l9', 'module_id' => 'm4', 'title' => 'Classes of Fire (A, B, C, D, K)', 'title_hi' => 'आग की श्रेणियाँ', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '18', 'order_index' => '1', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'l10', 'module_id' => 'm4', 'title' => 'Combustion & Ignition Sources', 'title_hi' => 'दहन और प्रज्वलन स्रोत', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '20', 'order_index' => '2', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'l11', 'module_id' => 'm5', 'title' => 'Sprinkler Systems', 'title_hi' => 'स्प्रिंकलर सिस्टम', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '22', 'order_index' => '0', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'l12', 'module_id' => 'm5', 'title' => 'Fire Alarm Systems', 'title_hi' => 'फायर अलार्म सिस्टम', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '18', 'order_index' => '1', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'l13', 'module_id' => 'm5', 'title' => 'Passive Fire Protection', 'title_hi' => 'निष्क्रिय अग्नि सुरक्षा', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '16', 'order_index' => '2', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'l14', 'module_id' => 'm6', 'title' => 'Evacuation Plan Design', 'title_hi' => 'निकासी योजना डिजाइन', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '20', 'order_index' => '0', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'l15', 'module_id' => 'm6', 'title' => 'Search & Rescue Techniques', 'title_hi' => 'खोज और बचाव तकनीकें', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '25', 'order_index' => '1', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'l16', 'module_id' => 'm7', 'title' => 'Types of Scaffolds', 'title_hi' => 'स्कैफोल्ड के प्रकार', 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'video_type' => 'youtube', 'pdf_url' => '', 'duration_minutes' => '18', 'order_index' => '0', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'l17', 'module_id' => 'm7', 'title' => 'Load Capacity & Safety Factors', 'title_hi' => 'लोड क्षमता और सुरक्षा कारक', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '20', 'order_index' => '1', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'l18', 'module_id' => 'm7', 'title' => 'Scaffold Erection & Dismantling', 'title_hi' => 'स्कैफोल्ड निर्माण और विघटन', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '22', 'order_index' => '2', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'l19', 'module_id' => 'm8', 'title' => 'Full Body Harness Usage', 'title_hi' => 'फुल बॉडी हार्नेस उपयोग', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '15', 'order_index' => '0', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'l20', 'module_id' => 'm8', 'title' => 'Guardrails & Safety Nets', 'title_hi' => 'गार्डरेल और सेफ्टी नेट', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '18', 'order_index' => '1', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'l21', 'module_id' => 'm9', 'title' => 'Inspection Checklist Creation', 'title_hi' => 'निरीक्षण चेकलिस्ट निर्माण', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '20', 'order_index' => '0', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'l22', 'module_id' => 'm9', 'title' => 'OSHA Construction Standards', 'title_hi' => 'OSHA निर्माण मानक', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '25', 'order_index' => '1', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'l23', 'module_id' => 'm10', 'title' => 'Electrical Shock Hazards', 'title_hi' => 'विद्युत शॉक खतरे', 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'video_type' => 'youtube', 'pdf_url' => '', 'duration_minutes' => '18', 'order_index' => '0', 'created_at' => '2024-03-01 10:00:00'],
    ['id' => 'l24', 'module_id' => 'm10', 'title' => 'Grounding & Bonding', 'title_hi' => 'ग्राउंडिंग और बॉन्डिंग', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '20', 'order_index' => '1', 'created_at' => '2024-03-01 10:00:00'],
    ['id' => 'l25', 'module_id' => 'm10', 'title' => 'GFCIs & Circuit Protection', 'title_hi' => 'जीएफसीआई और सर्किट सुरक्षा', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '15', 'order_index' => '2', 'created_at' => '2024-03-01 10:00:00'],
    ['id' => 'l26', 'module_id' => 'm11', 'title' => 'LOTO Procedure Steps', 'title_hi' => 'LOTO प्रक्रिया चरण', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '22', 'order_index' => '0', 'created_at' => '2024-03-01 10:00:00'],
    ['id' => 'l27', 'module_id' => 'm11', 'title' => 'Energy Isolation Devices', 'title_hi' => 'ऊर्जा अलगाव उपकरण', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '18', 'order_index' => '1', 'created_at' => '2024-03-01 10:00:00'],
    ['id' => 'l28', 'module_id' => 'm12', 'title' => 'Arc Flash Risk Assessment', 'title_hi' => 'आर्क फ्लैश जोखिम मूल्यांकन', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '25', 'order_index' => '0', 'created_at' => '2024-03-01 10:00:00'],
    ['id' => 'l29', 'module_id' => 'm12', 'title' => 'NFPA 70E Compliance', 'title_hi' => 'NFPA 70E अनुपालन', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '20', 'order_index' => '1', 'created_at' => '2024-03-01 10:00:00'],
    ['id' => 'l30', 'module_id' => 'm13', 'title' => 'Adult CPR Technique', 'title_hi' => 'वयस्क सीपीआर तकनीक', 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'video_type' => 'youtube', 'pdf_url' => '', 'duration_minutes' => '20', 'order_index' => '0', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'l31', 'module_id' => 'm13', 'title' => 'AED Operation', 'title_hi' => 'एईडी संचालन', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '15', 'order_index' => '1', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'l32', 'module_id' => 'm13', 'title' => 'Choking & Rescue Breathing', 'title_hi' => 'दम घुटने और बचाव श्वास', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '18', 'order_index' => '2', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'l33', 'module_id' => 'm14', 'title' => 'Wound Cleaning & Dressing', 'title_hi' => 'घाव की सफाई और ड्रेसिंग', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '20', 'order_index' => '0', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'l34', 'module_id' => 'm14', 'title' => 'Burns Treatment', 'title_hi' => 'जलने का उपचार', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '15', 'order_index' => '1', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'l35', 'module_id' => 'm14', 'title' => 'Fracture Immobilization', 'title_hi' => 'फ्रैक्चर स्थिरीकरण', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '18', 'order_index' => '2', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'l36', 'module_id' => 'm15', 'title' => 'Evacuation Route Planning', 'title_hi' => 'निकासी मार्ग योजना', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '20', 'order_index' => '0', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'l37', 'module_id' => 'm15', 'title' => 'Emergency Drills & Mock Exercises', 'title_hi' => 'आपातकालीन ड्रिल और मॉक अभ्यास', 'video_url' => '', 'video_type' => '', 'pdf_url' => '', 'duration_minutes' => '25', 'order_index' => '1', 'created_at' => '2024-03-15 10:00:00'],
];

foreach ($lessons as $l) {
    $existing = $db->getById('lessons', $l['id']);
    if (!$existing) {
        $db->insert('lessons', $l);
        echo "  Added lesson: {$l['title']}\n";
    }
}

$exams = [
    ['id' => 'e2', 'module_id' => 'm2', 'title' => 'PPE Knowledge Test', 'title_hi' => 'पीपीई ज्ञान परीक्षा', 'duration_minutes' => '20', 'pass_marks' => '60', 'total_marks' => '100', 'is_active' => 'true', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'e3', 'module_id' => 'm3', 'title' => 'Risk Assessment Exam', 'title_hi' => 'जोखिम मूल्यांकन परीक्षा', 'duration_minutes' => '25', 'pass_marks' => '50', 'total_marks' => '100', 'is_active' => 'true', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'e4', 'module_id' => 'm4', 'title' => 'Fire Chemistry Test', 'title_hi' => 'अग्नि रसायन परीक्षा', 'duration_minutes' => '20', 'pass_marks' => '40', 'total_marks' => '100', 'is_active' => 'true', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'e5', 'module_id' => 'm5', 'title' => 'Fire Prevention Systems Test', 'title_hi' => 'अग्नि रोकथाम प्रणाली परीक्षा', 'duration_minutes' => '25', 'pass_marks' => '50', 'total_marks' => '100', 'is_active' => 'true', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'e6', 'module_id' => 'm6', 'title' => 'Emergency Evacuation Exam', 'title_hi' => 'आपातकालीन निकासी परीक्षा', 'duration_minutes' => '20', 'pass_marks' => '50', 'total_marks' => '100', 'is_active' => 'true', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'e7', 'module_id' => 'm7', 'title' => 'Scaffolding Safety Exam', 'title_hi' => 'स्कैफोल्डिंग सुरक्षा परीक्षा', 'duration_minutes' => '25', 'pass_marks' => '50', 'total_marks' => '100', 'is_active' => 'true', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'e8', 'module_id' => 'm10', 'title' => 'Electrical Hazards Test', 'title_hi' => 'विद्युत खतरे परीक्षा', 'duration_minutes' => '25', 'pass_marks' => '50', 'total_marks' => '100', 'is_active' => 'true', 'created_at' => '2024-03-01 10:00:00'],
    ['id' => 'e9', 'module_id' => 'm11', 'title' => 'LOTO Procedures Exam', 'title_hi' => 'LOTO प्रक्रिया परीक्षा', 'duration_minutes' => '20', 'pass_marks' => '60', 'total_marks' => '100', 'is_active' => 'true', 'created_at' => '2024-03-01 10:00:00'],
    ['id' => 'e10', 'module_id' => 'm13', 'title' => 'CPR & First Aid Exam', 'title_hi' => 'सीपीआर और प्राथमिक चिकित्सा परीक्षा', 'duration_minutes' => '20', 'pass_marks' => '50', 'total_marks' => '100', 'is_active' => 'true', 'created_at' => '2024-03-15 10:00:00'],
];

foreach ($exams as $e) {
    $existing = $db->getById('exams', $e['id']);
    if (!$existing) {
        $db->insert('exams', $e);
        echo "  Added exam: {$e['title']}\n";
    }
}

$questions = [
    
    ['id' => 'q1', 'exam_id' => 'e1', 'question_text' => 'What is the primary purpose of industrial safety?', 'question_text_hi' => 'औद्योगिक सुरक्षा का प्राथमिक उद्देश्य क्या है?', 'options' => '["Increase production speed","Prevent workplace accidents and injuries","Reduce employee wages","Avoid government inspections"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q2', 'exam_id' => 'e1', 'question_text' => 'Which act governs factory safety in India?', 'question_text_hi' => 'भारत में कारखाना सुरक्षा को कौन सा अधिनियम नियंत्रित करता है?', 'options' => '["Companies Act 2013","Factories Act 1948","Industrial Disputes Act","Labour Laws Act 2000"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q3', 'exam_id' => 'e1', 'question_text' => 'What does HAZOP stand for?', 'question_text_hi' => 'HAZOP का पूरा नाम क्या है?', 'options' => '["Hazard and Operability Study","Hazardous Operations Protocol","Hazard Optimization Process","Hazard and Operations Plan"]', 'correct_option' => '0', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q4', 'exam_id' => 'e1', 'question_text' => 'Which of the following is a physical hazard?', 'question_text_hi' => 'निम्नलिखित में से कौन सा भौतिक खतरा है?', 'options' => '["Chemical spill","Excessive noise","Biological agent","Psychological stress"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q5', 'exam_id' => 'e1', 'question_text' => 'What is the first step in risk assessment?', 'question_text_hi' => 'जोखिम मूल्यांकन में पहला कदम क्या है?', 'options' => '["Implement controls","Hazard identification","Review documentation","Train employees"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q6', 'exam_id' => 'e1', 'question_text' => 'Safety signs with a blue circle indicate:', 'question_text_hi' => 'नीले वृत्त वाले सुरक्षा चिन्ह दर्शाते हैं:', 'options' => '["Warning","Prohibition","Mandatory action","Emergency information"]', 'correct_option' => '2', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q7', 'exam_id' => 'e1', 'question_text' => 'Which organization sets workplace safety standards internationally?', 'question_text_hi' => 'अंतरराष्ट्रीय स्तर पर कार्यस्थल सुरक्षा मानक कौन निर्धारित करता है?', 'options' => '["WHO","ILO","UNESCO","UNICEF"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q8', 'exam_id' => 'e1', 'question_text' => 'Near-miss incidents should be:', 'question_text_hi' => 'लगभग दुर्घटना (Near-miss) की घटनाओं को:', 'options' => '["Ignored if no injury occurred","Reported and investigated","Handled by HR only","Kept confidential"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q9', 'exam_id' => 'e1', 'question_text' => 'What does SDS stand for in chemical safety?', 'question_text_hi' => 'रासायनिक सुरक्षा में SDS का क्या अर्थ है?', 'options' => '["Safety Data Sheet","Safety Detection System","Standard Defense System","Secure Data Standard"]', 'correct_option' => '0', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q10', 'exam_id' => 'e1', 'question_text' => 'The hierarchy of hazard control starts with:', 'question_text_hi' => 'खतरे के नियंत्रण का पदानुक्रम किससे शुरू होता है?', 'options' => '["PPE","Administrative controls","Elimination","Engineering controls"]', 'correct_option' => '2', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],

    
    ['id' => 'q11', 'exam_id' => 'e2', 'question_text' => 'PPE stands for:', 'question_text_hi' => 'PPE का पूरा नाम है:', 'options' => '["Personal Protective Equipment","Personal Prevention Equipment","Professional Protective Equipment","Primary Protection Equipment"]', 'correct_option' => '0', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q12', 'exam_id' => 'e2', 'question_text' => 'Which PPE protects against head injuries?', 'question_text_hi' => 'सिर की चोटों से कौन सा PPE बचाता है?', 'options' => '["Safety goggles","Hard hat/Helmet","Ear plugs","Gloves"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q13', 'exam_id' => 'e2', 'question_text' => 'Safety shoes must have:', 'question_text_hi' => 'सुरक्षा जूतों में होना चाहिए:', 'options' => '["Soft sole","Steel toe cap","Open toe design","Fabric upper"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q14', 'exam_id' => 'e2', 'question_text' => 'When should PPE be inspected?', 'question_text_hi' => 'PPE का निरीक्षण कब करना चाहिए?', 'options' => '["Once a year","Before each use","Only when damaged","Monthly"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q15', 'exam_id' => 'e2', 'question_text' => 'For welding operations, which eye protection is required?', 'question_text_hi' => 'वेल्डिंग कार्यों के लिए कौन सी आंखों की सुरक्षा आवश्यक है?', 'options' => '["Regular sunglasses","Welding helmet with filter lens","Reading glasses","Clear safety glasses"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q16', 'exam_id' => 'e2', 'question_text' => 'Respiratory protection is needed when:', 'question_text_hi' => 'श्वसन सुरक्षा कब आवश्यक है:', 'options' => '["Working outdoors","Airborne contaminants exceed PEL","During lunch break","When temperature is high"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q17', 'exam_id' => 'e2', 'question_text' => 'Who is responsible for providing PPE?', 'question_text_hi' => 'PPE प्रदान करने की जिम्मेदारी किसकी है?', 'options' => '["Employee","Government","Employer","Insurance company"]', 'correct_option' => '2', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q18', 'exam_id' => 'e2', 'question_text' => 'Damaged PPE should be:', 'question_text_hi' => 'क्षतिग्रस्त PPE को:', 'options' => '["Repaired with tape","Replaced immediately","Used until next inspection","Shared with others"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q19', 'exam_id' => 'e2', 'question_text' => 'Which glove material is best for chemical handling?', 'question_text_hi' => 'रासायनिक पदार्थों के लिए कौन से दस्ताने सबसे अच्छे हैं?', 'options' => '["Cotton","Leather","Nitrile/Neoprene","Wool"]', 'correct_option' => '2', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],
    ['id' => 'q20', 'exam_id' => 'e2', 'question_text' => 'Fall protection harness should be worn at height above:', 'question_text_hi' => 'गिरावट सुरक्षा हार्नेस कितनी ऊंचाई से ऊपर पहनना चाहिए:', 'options' => '["3 feet","6 feet","10 feet","15 feet"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-01-01 10:00:00'],

    
    ['id' => 'q21', 'exam_id' => 'e4', 'question_text' => 'The three elements of the fire triangle are:', 'question_text_hi' => 'फायर ट्रायएंगल के तीन तत्व हैं:', 'options' => '["Heat, Fuel, Oxygen","Water, Fuel, Air","Heat, Water, Carbon","Fuel, Wind, Spark"]', 'correct_option' => '0', 'marks' => '10', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'q22', 'exam_id' => 'e4', 'question_text' => 'Class B fire involves:', 'question_text_hi' => 'क्लास B आग में शामिल है:', 'options' => '["Ordinary combustibles","Flammable liquids","Electrical equipment","Combustible metals"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'q23', 'exam_id' => 'e4', 'question_text' => 'Which extinguisher is used for electrical fires?', 'question_text_hi' => 'विद्युत आग के लिए कौन सा अग्निशामक उपयोग होता है?', 'options' => '["Water","Foam","CO2","Wet chemical"]', 'correct_option' => '2', 'marks' => '10', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'q24', 'exam_id' => 'e4', 'question_text' => 'Flash point is the temperature at which:', 'question_text_hi' => 'फ्लैश पॉइंट वह तापमान है जिस पर:', 'options' => '["Material melts","Vapors ignite briefly","Material explodes","Water boils"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'q25', 'exam_id' => 'e4', 'question_text' => 'Class D fire involves:', 'question_text_hi' => 'क्लास D आग में शामिल है:', 'options' => '["Wood and paper","Cooking oils","Combustible metals","Flammable gases"]', 'correct_option' => '2', 'marks' => '10', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'q26', 'exam_id' => 'e4', 'question_text' => 'PASS technique for fire extinguisher stands for:', 'question_text_hi' => 'अग्निशामक की PASS तकनीक का अर्थ है:', 'options' => '["Pull, Aim, Squeeze, Sweep","Push, Aim, Spray, Stop","Pull, Activate, Spray, Sweep","Push, Alert, Squeeze, Spray"]', 'correct_option' => '0', 'marks' => '10', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'q27', 'exam_id' => 'e4', 'question_text' => 'Auto-ignition temperature is when a material:', 'question_text_hi' => 'ऑटो-इग्निशन तापमान वह है जब सामग्री:', 'options' => '["Needs a spark to ignite","Catches fire spontaneously","Produces smoke","Changes color"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'q28', 'exam_id' => 'e4', 'question_text' => 'Which type of fire involves cooking oils and fats?', 'question_text_hi' => 'खाना पकाने के तेल और वसा से कौन सी आग लगती है?', 'options' => '["Class A","Class B","Class C","Class K"]', 'correct_option' => '3', 'marks' => '10', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'q29', 'exam_id' => 'e4', 'question_text' => 'The fourth element of fire tetrahedron is:', 'question_text_hi' => 'फायर टेट्राहेड्रॉन का चौथा तत्व है:', 'options' => '["Water","Chemical chain reaction","Wind","Electricity"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-01-05 10:00:00'],
    ['id' => 'q30', 'exam_id' => 'e4', 'question_text' => 'Water should NEVER be used on which fire class?', 'question_text_hi' => 'पानी का उपयोग किस प्रकार की आग पर कभी नहीं करना चाहिए?', 'options' => '["Class A","Class B - Flammable liquids","Class D - Metals","Both B and D"]', 'correct_option' => '3', 'marks' => '10', 'created_at' => '2024-01-05 10:00:00'],

    
    ['id' => 'q31', 'exam_id' => 'e7', 'question_text' => 'Scaffolding must be inspected:', 'question_text_hi' => 'स्कैफोल्डिंग का निरीक्षण करना चाहिए:', 'options' => '["Once a month","Before each work shift","Annually","Only after rain"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'q32', 'exam_id' => 'e7', 'question_text' => 'The maximum gap between scaffold platform and wall should be:', 'question_text_hi' => 'स्कैफोल्ड प्लेटफॉर्म और दीवार के बीच अधिकतम अंतर होना चाहिए:', 'options' => '["14 inches","18 inches","24 inches","36 inches"]', 'correct_option' => '0', 'marks' => '10', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'q33', 'exam_id' => 'e7', 'question_text' => 'Scaffold base plates are used to:', 'question_text_hi' => 'स्कैफोल्ड बेस प्लेट का उपयोग किसके लिए होता है:', 'options' => '["Increase height","Distribute load evenly","Attach guardrails","Connect cross braces"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'q34', 'exam_id' => 'e7', 'question_text' => 'Who can erect or dismantle scaffolding?', 'question_text_hi' => 'स्कैफोल्डिंग कौन लगा या हटा सकता है?', 'options' => '["Any worker","Only competent/trained person","Security guard","Office staff"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'q35', 'exam_id' => 'e7', 'question_text' => 'Scaffold planks should extend beyond support by:', 'question_text_hi' => 'स्कैफोल्ड तख्ते को सपोर्ट से आगे कितना बढ़ाना चाहिए:', 'options' => '["At least 6 inches but not more than 12 inches","As much as possible","Exactly 24 inches","No extension needed"]', 'correct_option' => '0', 'marks' => '10', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'q36', 'exam_id' => 'e7', 'question_text' => 'Guardrails on scaffolding should be at height of:', 'question_text_hi' => 'स्कैफोल्डिंग पर गार्डरेल की ऊंचाई होनी चाहिए:', 'options' => '["30 inches","38-45 inches","50 inches","60 inches"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'q37', 'exam_id' => 'e7', 'question_text' => 'Scaffolding should not be used during:', 'question_text_hi' => 'स्कैफोल्डिंग का उपयोग कब नहीं करना चाहिए:', 'options' => '["Daytime","Storms and high winds","Summer season","Winter season"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'q38', 'exam_id' => 'e7', 'question_text' => 'The load capacity of a scaffold must be:', 'question_text_hi' => 'स्कैफोल्ड की भार क्षमता होनी चाहिए:', 'options' => '["Equal to workers weight","4 times the intended load","2 times the intended load","Unlimited"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'q39', 'exam_id' => 'e7', 'question_text' => 'Toe boards on scaffolding prevent:', 'question_text_hi' => 'स्कैफोल्डिंग पर टो बोर्ड किसे रोकते हैं:', 'options' => '["Workers from climbing","Tools and materials from falling","Rain water collection","Wind damage"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-02-01 10:00:00'],
    ['id' => 'q40', 'exam_id' => 'e7', 'question_text' => 'Access to scaffold platforms should be through:', 'question_text_hi' => 'स्कैफोल्ड प्लेटफॉर्म तक पहुंच किसके माध्यम से होनी चाहिए:', 'options' => '["Climbing the frame","Proper ladder or stairway","Jumping","Any convenient way"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-02-01 10:00:00'],

    
    ['id' => 'q41', 'exam_id' => 'e10', 'question_text' => 'CPR compression rate for adults should be:', 'question_text_hi' => 'वयस्कों के लिए CPR संपीड़न दर होनी चाहिए:', 'options' => '["60-80 per minute","100-120 per minute","140-160 per minute","50-60 per minute"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'q42', 'exam_id' => 'e10', 'question_text' => 'The depth of chest compression for adult CPR is:', 'question_text_hi' => 'वयस्क CPR के लिए छाती संपीड़न की गहराई है:', 'options' => '["1 inch","2-2.4 inches","3 inches","4 inches"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'q43', 'exam_id' => 'e10', 'question_text' => 'AED stands for:', 'question_text_hi' => 'AED का पूरा नाम है:', 'options' => '["Automatic Emergency Device","Automated External Defibrillator","Advanced Emergency Detector","Auto Electric Defibrillator"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'q44', 'exam_id' => 'e10', 'question_text' => 'For a choking adult, you should perform:', 'question_text_hi' => 'दम घुटने वाले वयस्क के लिए क्या करना चाहिए:', 'options' => '["Finger sweep","Heimlich maneuver (abdominal thrusts)","Slap on the back only","Give water to drink"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'q45', 'exam_id' => 'e10', 'question_text' => 'First step in any emergency is:', 'question_text_hi' => 'किसी भी आपातकाल में पहला कदम है:', 'options' => '["Start CPR","Call ambulance","Ensure scene safety","Give first aid"]', 'correct_option' => '2', 'marks' => '10', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'q46', 'exam_id' => 'e10', 'question_text' => 'For a severe burn, the first action is:', 'question_text_hi' => 'गंभीर जलने पर पहली कार्रवाई है:', 'options' => '["Apply ice directly","Cool with running water for 10-20 minutes","Apply butter","Cover with cotton"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'q47', 'exam_id' => 'e10', 'question_text' => 'Signs of shock include:', 'question_text_hi' => 'सदमे के लक्षण हैं:', 'options' => '["High blood pressure","Pale, cold, clammy skin","Increased urination","Normal breathing"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'q48', 'exam_id' => 'e10', 'question_text' => 'A fracture should be immobilized:', 'question_text_hi' => 'फ्रैक्चर को स्थिर करना चाहिए:', 'options' => '["By trying to set the bone","With a splint above and below the injury","By massaging the area","By applying heat"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'q49', 'exam_id' => 'e10', 'question_text' => 'When controlling bleeding, the first step is:', 'question_text_hi' => 'रक्तस्राव नियंत्रित करने में पहला कदम है:', 'options' => '["Apply tourniquet","Direct pressure with clean cloth","Elevate the limb","Apply antiseptic"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-03-15 10:00:00'],
    ['id' => 'q50', 'exam_id' => 'e10', 'question_text' => 'The recovery position is used for:', 'question_text_hi' => 'रिकवरी पोजीशन का उपयोग किसके लिए होता है:', 'options' => '["Conscious patients","Unconscious breathing patients","Patients with spinal injury","Patients with broken legs"]', 'correct_option' => '1', 'marks' => '10', 'created_at' => '2024-03-15 10:00:00'],
];

foreach ($questions as $q) {
    $existing = $db->getById('questions', $q['id']);
    if (!$existing) {
        $db->insert('questions', $q);
        echo "  Added question: {$q['id']}\n";
    }
}

$admissions = [
    ['id' => 'adm1', 'name' => 'Rahul Sharma', 'email' => 'rahul.sharma@gmail.com', 'mobile' => '9876543210', 'course_id' => 'c1', 'qualification' => '12th Pass', 'aadhar_number' => '1234-5678-9012', 'documents' => '', 'status' => 'approved', 'remarks' => 'All documents verified', 'created_at' => '2024-04-01 09:00:00'],
    ['id' => 'adm2', 'name' => 'Priya Patel', 'email' => 'priya.patel@gmail.com', 'mobile' => '9876543211', 'course_id' => 'c2', 'qualification' => '12th Pass', 'aadhar_number' => '2345-6789-0123', 'documents' => '', 'status' => 'approved', 'remarks' => 'Eligible for scholarship', 'created_at' => '2024-04-02 10:30:00'],
    ['id' => 'adm3', 'name' => 'Amit Kumar', 'email' => 'amit.kumar@yahoo.com', 'mobile' => '9876543212', 'course_id' => 'c3', 'qualification' => '10th Pass', 'aadhar_number' => '3456-7890-1234', 'documents' => '', 'status' => 'pending', 'remarks' => '', 'created_at' => '2024-04-05 11:00:00'],
    ['id' => 'adm4', 'name' => 'Sunita Devi', 'email' => 'sunita.devi@gmail.com', 'mobile' => '9876543213', 'course_id' => 'c4', 'qualification' => '12th Pass - Science', 'aadhar_number' => '4567-8901-2345', 'documents' => '', 'status' => 'approved', 'remarks' => 'Strong technical background', 'created_at' => '2024-04-08 14:00:00'],
    ['id' => 'adm5', 'name' => 'Vikram Singh', 'email' => 'vikram.singh@outlook.com', 'mobile' => '9876543214', 'course_id' => 'c5', 'qualification' => '8th Pass', 'aadhar_number' => '5678-9012-3456', 'documents' => '', 'status' => 'approved', 'remarks' => 'First aid experience', 'created_at' => '2024-04-10 09:30:00'],
    ['id' => 'adm6', 'name' => 'Neha Gupta', 'email' => 'neha.gupta@gmail.com', 'mobile' => '9876543215', 'course_id' => 'c1', 'qualification' => 'B.Sc Chemistry', 'aadhar_number' => '6789-0123-4567', 'documents' => '', 'status' => 'pending', 'remarks' => 'Awaiting document verification', 'created_at' => '2024-04-12 16:00:00'],
    ['id' => 'adm7', 'name' => 'Rajesh Verma', 'email' => 'rajesh.verma@gmail.com', 'mobile' => '9876543216', 'course_id' => 'c2', 'qualification' => '12th Pass', 'aadhar_number' => '7890-1234-5678', 'documents' => '', 'status' => 'rejected', 'remarks' => 'Incomplete documents submitted', 'created_at' => '2024-04-15 10:00:00'],
    ['id' => 'adm8', 'name' => 'Anita Mehra', 'email' => 'anita.mehra@yahoo.com', 'mobile' => '9876543217', 'course_id' => 'c3', 'qualification' => '10th Pass', 'aadhar_number' => '8901-2345-6789', 'documents' => '', 'status' => 'approved', 'remarks' => 'Construction site experience - 2 years', 'created_at' => '2024-04-18 11:30:00'],
    ['id' => 'adm9', 'name' => 'Deepak Yadav', 'email' => 'deepak.yadav@gmail.com', 'mobile' => '9876543218', 'course_id' => 'c4', 'qualification' => 'ITI Electrician', 'aadhar_number' => '9012-3456-7890', 'documents' => '', 'status' => 'pending', 'remarks' => 'Interview scheduled', 'created_at' => '2024-04-20 13:00:00'],
    ['id' => 'adm10', 'name' => 'Kavita Joshi', 'email' => 'kavita.joshi@gmail.com', 'mobile' => '9876543219', 'course_id' => 'c5', 'qualification' => '12th Pass - Biology', 'aadhar_number' => '0123-4567-8901', 'documents' => '', 'status' => 'approved', 'remarks' => 'Nursing background', 'created_at' => '2024-04-22 09:00:00'],
    ['id' => 'adm11', 'name' => 'Manoj Tiwari', 'email' => 'manoj.tiwari@gmail.com', 'mobile' => '9876543220', 'course_id' => 'c1', 'qualification' => 'Diploma in Engineering', 'aadhar_number' => '1111-2222-3333', 'documents' => '', 'status' => 'approved', 'remarks' => 'Industry experience - 5 years', 'created_at' => '2024-04-25 10:00:00'],
    ['id' => 'adm12', 'name' => 'Pooja Mishra', 'email' => 'pooja.mishra@yahoo.com', 'mobile' => '9876543221', 'course_id' => 'c3', 'qualification' => '10th Pass', 'aadhar_number' => '4444-5555-6666', 'documents' => '', 'status' => 'pending', 'remarks' => '', 'created_at' => '2024-04-28 15:00:00'],
    ['id' => 'adm13', 'name' => 'Suresh Chauhan', 'email' => 'suresh.chauhan@gmail.com', 'mobile' => '9876543222', 'course_id' => 'c2', 'qualification' => '12th Pass', 'aadhar_number' => '7777-8888-9999', 'documents' => '', 'status' => 'approved', 'remarks' => 'Fire brigade volunteer', 'created_at' => '2024-05-01 11:00:00'],
    ['id' => 'adm14', 'name' => 'Rekha Pandey', 'email' => 'rekha.pandey@gmail.com', 'mobile' => '9876543223', 'course_id' => 'c5', 'qualification' => 'GNM Nursing', 'aadhar_number' => '2222-3333-4444', 'documents' => '', 'status' => 'approved', 'remarks' => 'Hospital experience - 3 years', 'created_at' => '2024-05-05 09:30:00'],
    ['id' => 'adm15', 'name' => 'Arjun Reddy', 'email' => 'arjun.reddy@outlook.com', 'mobile' => '9876543224', 'course_id' => 'c4', 'qualification' => 'B.Tech Electrical', 'aadhar_number' => '5555-6666-7777', 'documents' => '', 'status' => 'rejected', 'remarks' => 'Age criteria not met', 'created_at' => '2024-05-08 14:00:00'],
];

foreach ($admissions as $a) {
    $existing = $db->getById('admission_applications', $a['id']);
    if (!$existing) {
        $db->insert('admission_applications', $a);
        echo "  Added admission: {$a['name']}\n";
    }
}

echo "\nMock data seeding complete!\n";
echo "Summary:\n";
echo "  Modules: " . count($db->getAll('modules')) . "\n";
echo "  Lessons: " . count($db->getAll('lessons')) . "\n";
echo "  Exams: " . count($db->getAll('exams')) . "\n";
echo "  Questions: " . count($db->getAll('questions')) . "\n";
echo "  Admissions: " . count($db->getAll('admission_applications')) . "\n";
