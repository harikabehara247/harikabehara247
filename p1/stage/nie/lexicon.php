<?php
/* =====================================================================
 * HView Native Intelligence Engine: built-in language resources (v1)
 * English, Hindi (Devanagari), Telugu, Hinglish (+ common romanised Telugu).
 * Everything here is data; businesses add their own synonyms and terms
 * in Knowledge Studio. No external services.
 * ===================================================================== */

/* multi-word phrases rewritten to one canonical token BEFORE tokenising (longest first) */
function nie_lex_phrases(){
    return [
        'how much' => 'price', 'kitna hai' => 'price', 'kitne ka' => 'price', 'kitne ki' => 'price', 'kitna lagega' => 'price', 'kya rate' => 'price', 'kya price' => 'price',
        'कितना है' => 'price', 'कितने का' => 'price', 'कितने की' => 'price', 'ఎంత అవుతుంది' => 'price', 'entha avutundi' => 'price',
        'hair cut' => 'haircut', 'హెయిర్ కట్' => 'haircut', 'हेयर कट' => 'haircut', 'बाल कटवाना' => 'haircut', 'बाल कटाई' => 'haircut',
        'hair spa' => 'hairspa', 'హెయిర్ స్పా' => 'hairspa', 'हेयर स्पा' => 'hairspa',
        'what time' => 'hours', 'kab khulta' => 'hours', 'kab tak' => 'hours', 'kab band' => 'hours', 'opening time' => 'hours', 'closing time' => 'hours', 'working hours' => 'hours',
        'कब खुलता' => 'hours', 'कब तक' => 'hours', 'ఎప్పుడు తెరుస్తారు' => 'hours', 'eppudu open' => 'hours',
        'call me' => 'handoff', 'call back' => 'handoff', 'talk to' => 'handoff', 'speak to' => 'handoff', 'real person' => 'handoff', 'baat karni' => 'handoff', 'baat karao' => 'handoff',
        'बात करनी' => 'handoff', 'बात कराओ' => 'handoff', 'बात करें' => 'handoff', 'baat karein' => 'handoff', 'మాట్లాడాలి' => 'handoff', 'మాట్లాడండి' => 'handoff',
        'thank you' => 'thanks', 'thanks a lot' => 'thanks', 'dhanyavad' => 'thanks', 'shukriya' => 'thanks',
        'what services' => 'services', 'which services' => 'services', 'kya kya' => 'services', 'kaun kaun' => 'services', 'क्या क्या' => 'services', 'ఏ సర్వీసులు' => 'services', 'ఏమేమి' => 'services',
        'day after tomorrow' => 'dayaftertomorrow', 'next week' => 'nextweek',
        'book karna' => 'book', 'book karo' => 'book', 'book kar' => 'book', 'బుక్ చేయండి' => 'book', 'బుక్ చేయాలి' => 'book', 'बुक करना' => 'book', 'बुक करें' => 'book',
        'how long' => 'duration', 'kitna time' => 'duration', 'kitni der' => 'duration', 'कितना समय' => 'duration', 'ఎంత సమయం' => 'duration', 'ఎంత టైమ్' => 'duration',
        'payment method' => 'payment', 'pay by' => 'payment', 'g pay' => 'gpay', 'phone pe' => 'phonepe',
    ];
}
/* single-word surface form → canonical concept (language-independent keys) */
function nie_lex_synonyms(){
    static $m = null; if ($m !== null) return $m;
    $g = [
        'price' => 'price prices pricing cost costs rate rates charge charges fee fees amount kitna kitne kitni daam dam keemat kimat kimmat paisa paise rupees rupee rs inr ₹ charges कीमत कीमतें दाम कितना कितने कितनी रेट शुल्क फीस पैसे ధర ధరలు ఎంత ఖర్చు రేటు ఫీజు entha dhara rate',
        'hours' => 'timing timings time hours hour open opens opening close closes closing closed holiday holidays khula khulta khulti band samay waqt vakt समय टाइम खुला खुलता बंद टైమ్ టైమింగ్స్ సమయం వేళలు తెరిచి తెరుస్తారు మూసి సెలవు timings',
        'location' => 'address location located where map maps direction directions reach kahan kahaan kidhar pata place area landmark पता कहाँ कहां लोकेशन ఎక్కడ చిరునామా అడ్రస్ లొకేషన్ ekkada address',
        'contact' => 'phone number contact mobile whatsapp call फोन नंबर संपर्क ఫోన్ నంబర్ కాల్',
        'book' => 'book booking booked appointment appointments slot slots reserve reservation schedule visit बुक बुकिंग अपॉइंटमेंट स्लॉट బుక్ బుకింగ్ అపాయింట్‌మెంట్ అపాయింట్మెంట్ స్లాట్',
        'handoff' => 'human person staff manager owner agent insaan callback इंसान मैनेजर మనిషి మేనేజర్',
        'greeting' => 'hi hello hey hii hiii namaste namaskar namaskaram salaam salam vanakkam नमस्ते नमस्कार హాయ్ నమస్కారం నమస్తే',
        'thanks' => 'thanks thank thx thankyou dhanyavaad dhanyawad shukriya धन्यवाद शुक्रिया ధన్యవాదాలు థ్యాంక్స్',
        'services' => 'services service menu offerings treatments treatment packages list सेवाएं सर्विस సర్వీసులు సేవలు సర్వీస్',
        'cancel' => 'cancel cancellation radd रद्द कैंसल రద్దు క్యాన్సిల్',
        'reschedule' => 'reschedule postpone prepone change shift बदलना మార్చాలి',
        'payment' => 'payment pay upi gpay phonepe paytm card cash online भुगतान पेमेंट చెల్లింపు పేమెంట్',
        'offer' => 'offer offers discount discounts deal deals coupon sale chhoot ऑफर छूट डिस्काउंट ఆఫర్ డిస్కౌంట్ తగ్గింపు',
        'home' => 'home house residence ghar घर ఇల్లు ఇంటికి',
        'parking' => 'parking park पार्किंग పార్కింగ్',
        'duration' => 'duration long minutes mins der समय-अवधि వ్యవధి',
        'doctor' => 'doctor doctors dr daktar physician dentist specialist डॉक्टर डाक्टर డాక్టర్ వైద్యుడు',
        'staff_member' => 'stylist trainer teacher tutor beautician expert',
        'today' => 'today aaj abhi tonight आज ఈరోజు ఇవాళ',
        'tomorrow' => 'tomorrow tmrw tmr kal कल రేపు repu',
        'dayaftertomorrow' => 'parso parson परसों ఎల్లుండి',
        'mon' => 'monday mon somvar सोमवार సోమవారం', 'tue' => 'tuesday tue tues mangalvar मंगलवार మంగళవారం', 'wed' => 'wednesday wed budhvar बुधवार బుధవారం',
        'thu' => 'thursday thu thurs guruvar वीरवार गुरुवार గురువారం', 'fri' => 'friday fri shukravar शुक्रवार శుక్రవారం', 'sat' => 'saturday sat shanivar शनिवार శనివారం',
        'sun' => 'sunday sun ravivar itwar रविवार ఆదివారం',
        'yes' => 'yes yeah yep ok okay haan ha han ji sure confirm हाँ हां जी అవును సరే ఓకే avunu sare',
        'no' => 'no nope nahi nahin na नहीं ना కాదు వద్దు ledu vaddu',
        'haircut' => 'haircut haircuts cutting कटिंग కటింగ్',
        'hairspa' => 'hairspa',
    ];
    $m = [];
    foreach ($g as $k => $words) foreach (preg_split('/\s+/u', $words) as $wd) if ($wd !== '') $m[mb_strtolower($wd)] = $k;
    return $m;
}
/* concepts that are intents (the rest are entities / topics) */
function nie_lex_intents(){ return ['price', 'hours', 'location', 'contact', 'book', 'handoff', 'greeting', 'thanks', 'services', 'cancel', 'reschedule', 'payment', 'offer', 'parking', 'duration', 'yes', 'no']; }
function nie_lex_stopwords(){
    static $s = null; if ($s !== null) return $s;
    $w = 'a an the is are am was were be do does did can could will would shall should i you we they he she it me my your our their us to of for in on at by with and or but if what how when where which who whom why this that these those there here please pls plz sir madam maam mam hi hello also just only very so any some about from into up out tell know want need like get have has had week weekend month now right currently these days';
    $h = 'kya hai hain ho ka ki ke ko se me mein main mai mujhe aap aapka aapki aapke tum tera mera meri hum hamara bhi to toh na hi ji h he hy hota hoti hote karna karne karo kar sakte sakta chahiye chahte batao bataiye bolo wala wali wale ye yeh woh wo milega milegi milenge milta milti sakte sakta sakti dete deti dena karte karti lagega lagta padega rahe raha rahi hoga hogi hote';
    $hd = 'क्या है हैं हो का की के को से में मैं मुझे आप आपका आपकी आपके हम भी तो ही जी यह वह और या बताइए बताओ चाहिए मिलेगा मिलेगी मिलता सकते सकता सकती करते करना होगा होगी रहे';
    $te = 'మీ మీరు నేను నాకు మా మేము ఏమి ఎలా ఎక్కడ ఉంది ఉందా ఉన్నారా ఉంటుంది కావాలి చెప్పండి అండి గారు ఈ ఆ కి కు లో తో మరియు లేదా ఏం ఏంటి enti ela undi unda andi garu cheppandi kavali naaku meeru ఉంటారా ఉంటుందా చేస్తారా చేయాలి ఇస్తారా వస్తారా వస్తుందా ఏమైనా ఏమిటి';
    $s = array_flip(preg_split('/\s+/u', "$w $h $hd $te"));
    unset($s['when'], $s['where'], $s['how']); /* kept: they carry intent through phrases first */
    return $s;
}
/* language markers for romanised text */
function nie_lex_hinglish_markers(){ return array_flip(explode(' ', 'kya hai hain kitna kitne kitni kab kahan kidhar aap aapka mujhe chahiye karna karo kar sakte milega milegi hoga hogi nahi nahin kal aaj parso wala wali bhai bhaiya didi ji batao bataiye theek accha acha haan')); }
function nie_lex_tenglish_markers(){ return array_flip(explode(' ', 'enti ela undi unda unnara entha ekkada eppudu kavali cheppandi andi garu repu ivala ledu vaddu avunu sare cheyandi cheyali emiti')); }

/* system replies in each language. Business answers come from the business's own knowledge. */
function nie_lex_templates(){
    return [
    'greeting' => ['en' => 'Hi! Welcome to {b}. How can I help you today?', 'hi' => 'नमस्ते! {b} में आपका स्वागत है। बताइए, मैं आपकी क्या मदद करूँ?', 'te' => 'నమస్కారం! {b} కి స్వాగతం. మీకు ఎలా సహాయం చేయగలను?', 'hinglish' => 'Namaste! {b} mein aapka swagat hai. Bataiye, main kaise madad karun?'],
    'thanks' => ['en' => "You're welcome! Anything else I can help with?", 'hi' => 'आपका स्वागत है! और कुछ मदद चाहिए?', 'te' => 'సంతోషం! ఇంకేమైనా సహాయం కావాలా?', 'hinglish' => 'Welcome! Aur kuch madad chahiye?'],
    'price_one' => ['en' => '{s}: {p}{d}.', 'hi' => '{s} की कीमत: {p}{d}।', 'te' => '{s} ధర: {p}{d}.', 'hinglish' => '{s} ka price: {p}{d}.'],
    'duration_one' => ['en' => '{s} takes about {m} minutes.', 'hi' => '{s} में लगभग {m} मिनट लगते हैं।', 'te' => '{s} కి సుమారు {m} నిమిషాలు పడుతుంది.', 'hinglish' => '{s} mein lagbhag {m} minute lagte hain.'],
    'price_list' => ['en' => 'Here are our prices:', 'hi' => 'हमारी कीमतें:', 'te' => 'మా ధరలు:', 'hinglish' => 'Hamare prices:'],
    'services_list' => ['en' => 'Here is what we offer:', 'hi' => 'हमारी सेवाएँ:', 'te' => 'మా సేవలు:', 'hinglish' => 'Hamari services:'],
    'ask_book' => ['en' => 'Would you like to book?', 'hi' => 'क्या आप बुक करना चाहेंगे?', 'te' => 'బుక్ చేయమంటారా?', 'hinglish' => 'Kya aap book karna chahenge?'],
    'open_day' => ['en' => 'Yes, we are open on {day}: {h}.', 'hi' => 'हाँ, हम {day} को खुले हैं: {h}।', 'te' => 'అవును, {day} మేము తెరిచి ఉంటాము: {h}.', 'hinglish' => 'Haan, hum {day} ko open hain: {h}.'],
    'closed_day' => ['en' => 'Sorry, we are closed on {day}.', 'hi' => 'माफ़ कीजिए, {day} को हम बंद रहते हैं।', 'te' => 'క్షమించండి, {day} మేము మూసి ఉంటాము.', 'hinglish' => 'Sorry, {day} ko hum band rehte hain.'],
    'hours_all' => ['en' => 'Our hours:', 'hi' => 'हमारा समय:', 'te' => 'మా పని వేళలు:', 'hinglish' => 'Hamari timings:'],
    'open_now' => ['en' => 'We are open right now.', 'hi' => 'अभी हम खुले हैं।', 'te' => 'ఇప్పుడు తెరిచే ఉంది.', 'hinglish' => 'Abhi hum open hain.'],
    'closed_now' => ['en' => 'We are closed right now.', 'hi' => 'अभी हम बंद हैं।', 'te' => 'ఇప్పుడు మూసి ఉంది.', 'hinglish' => 'Abhi hum band hain.'],
    'location' => ['en' => 'We are at: {a}.', 'hi' => 'हमारा पता: {a}।', 'te' => 'మా చిరునామా: {a}.', 'hinglish' => 'Hamara address: {a}.'],
    'no_address' => ['en' => 'Please call us for directions.', 'hi' => 'रास्ते के लिए कृपया हमें कॉल करें।', 'te' => 'దారి కోసం దయచేసి మాకు కాల్ చేయండి.', 'hinglish' => 'Direction ke liye please call karein.'],
    'call' => ['en' => 'Call: {p}', 'hi' => 'कॉल करें: {p}', 'te' => 'కాల్ చేయండి: {p}', 'hinglish' => 'Call karein: {p}'],
    'map' => ['en' => 'Map: {m}', 'hi' => 'नक्शा: {m}', 'te' => 'మ్యాప్: {m}', 'hinglish' => 'Map: {m}'],
    'book_prompt' => ['en' => 'Happy to book that for you! Pick a service and a time below.', 'hi' => 'ज़रूर! नीचे सेवा और समय चुनें।', 'te' => 'తప్పకుండా! కింద సర్వీస్, సమయం ఎంచుకోండి.', 'hinglish' => 'Zaroor! Neeche service aur time chuniye.'],
    'clarify' => ['en' => 'Did you mean one of these?', 'hi' => 'क्या आप इनमें से कुछ पूछ रहे हैं?', 'te' => 'మీరు వీటిలో దేని గురించి అడుగుతున్నారు?', 'hinglish' => 'Kya aap inmein se kuch pooch rahe hain?'],
    'unknown' => ['en' => "I don't have that information yet. Please share your name and 10-digit mobile number and our team will get back to you.", 'hi' => 'यह जानकारी अभी मेरे पास नहीं है। अपना नाम और 10 अंकों का मोबाइल नंबर भेजें, हमारी टीम आपसे संपर्क करेगी।', 'te' => 'ఈ సమాచారం ప్రస్తుతం నా దగ్గర లేదు. మీ పేరు, 10 అంకెల మొబైల్ నంబర్ పంపండి, మా బృందం మిమ్మల్ని సంప్రదిస్తుంది.', 'hinglish' => 'Yeh jaankari abhi mere paas nahi hai. Apna naam aur 10-digit mobile number bhejiye, hamari team aapse contact karegi.'],
    'unknown_phone' => ['en' => 'I have noted your question. Our team will call you on {p} shortly.', 'hi' => 'आपका सवाल नोट कर लिया है। हमारी टीम जल्द ही {p} पर कॉल करेगी।', 'te' => 'మీ ప్రశ్నను నమోదు చేశాము. మా బృందం త్వరలో {p} కి కాల్ చేస్తుంది.', 'hinglish' => 'Aapka sawal note kar liya hai. Hamari team jaldi {p} par call karegi.'],
    'handoff' => ['en' => 'Sure! I have asked our team to call you on {p} shortly.', 'hi' => 'ज़रूर! हमारी टीम जल्द ही {p} पर कॉल करेगी।', 'te' => 'తప్పకుండా! మా బృందం త్వరలో {p} కి కాల్ చేస్తుంది.', 'hinglish' => 'Zaroor! Hamari team jaldi {p} par call karegi.'],
    'handoff_ask' => ['en' => 'Sure! Please share your name and 10-digit mobile number and our team will call you shortly.', 'hi' => 'ज़रूर! अपना नाम और 10 अंकों का मोबाइल नंबर भेजें, हमारी टीम जल्द कॉल करेगी।', 'te' => 'తప్పకుండా! మీ పేరు, 10 అంకెల మొబైల్ నంబర్ పంపండి, మా బృందం త్వరలో కాల్ చేస్తుంది.', 'hinglish' => 'Zaroor! Apna naam aur 10-digit mobile number bhejiye, team jaldi call karegi.'],
    'ack' => ['en' => 'Thank you{n}! We have your number {p}{r}. The team will confirm with you shortly.', 'hi' => 'धन्यवाद{n}! आपका नंबर {p} नोट कर लिया है{r}। हमारी टीम जल्द ही आपसे पुष्टि करेगी।', 'te' => 'ధన్యవాదాలు{n}! మీ నంబర్ {p} నమోదు చేశాము{r}. మా బృందం త్వరలో మీతో నిర్ధారిస్తుంది.', 'hinglish' => 'Thank you{n}! Aapka number {p} note kar liya hai{r}. Hamari team jaldi confirm karegi.'],
    'cancel' => ['en' => 'I can help with that. Please share your booking number or mobile number and our team will cancel or change it for you.', 'hi' => 'ज़रूर। अपना बुकिंग नंबर या मोबाइल नंबर भेजें, हमारी टीम उसे रद्द या बदल देगी।', 'te' => 'తప్పకుండా. మీ బుకింగ్ నంబర్ లేదా మొబైల్ నంబర్ పంపండి, మా బృందం దాన్ని రద్దు చేస్తుంది లేదా మారుస్తుంది.', 'hinglish' => 'Zaroor. Apna booking number ya mobile number bhejiye, team use cancel ya change kar degi.'],
    ];
}
function nie_lex_days(){
    return ['en' => ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'],
        'hi' => ['mon' => 'सोमवार', 'tue' => 'मंगलवार', 'wed' => 'बुधवार', 'thu' => 'गुरुवार', 'fri' => 'शुक्रवार', 'sat' => 'शनिवार', 'sun' => 'रविवार'],
        'te' => ['mon' => 'సోమవారం', 'tue' => 'మంగళవారం', 'wed' => 'బుధవారం', 'thu' => 'గురువారం', 'fri' => 'శుక్రవారం', 'sat' => 'శనివారం', 'sun' => 'ఆదివారం']];
}
function nie_lex_buttons(){
    return ['book' => ['en' => 'Book appointment', 'hi' => 'अपॉइंटमेंट बुक करें', 'te' => 'అపాయింట్‌మెంట్ బుక్', 'hinglish' => 'Book appointment'],
        'prices' => ['en' => 'Prices', 'hi' => 'कीमतें', 'te' => 'ధరలు', 'hinglish' => 'Prices'],
        'timings' => ['en' => 'Timings', 'hi' => 'समय', 'te' => 'సమయం', 'hinglish' => 'Timings'],
        'team' => ['en' => 'Talk to the team', 'hi' => 'टीम से बात करें', 'te' => 'టీమ్‌తో మాట్లాడండి', 'hinglish' => 'Team se baat karein']];
}
