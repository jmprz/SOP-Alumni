<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

$source_avatar = 'default_avatar.png';
$source_cert = 'default_cert.png'; 

if (!file_exists($source_avatar) || !file_exists($source_cert)) {
    die("<h3>❌ Seeding Aborted!</h3><p>Please place <b>'default_avatar.png'</b> and <b>'default_cert.pdf'</b> in this directory first.</p>");
}

// 50 High-Fidelity Alumnus Profiles mapped to structural tracks
$mock_alumni = [
    [
        'first_name' => 'Juan', 'middle_name' => 'Reyes', 'last_name' => 'Dela Cruz',
        'username' => 'juan.delacruz', 'birthday' => '1998-05-12', 'email' => 'juan.delacruz@email.com',
        'contact_number' => '09171234567', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'The Motor Control training directly landed me a role as a lead industrial plant technician, giving me a 40% salary increase.',
        'programs' => [['title' => 'ADVANCE MOTOR CONTROL', 'cert' => 'NCII', 'year' => 2024]]
    ],
    [
        'first_name' => 'Maria', 'middle_name' => '', 'last_name' => 'Santos',
        'username' => 'maria.santos', 'birthday' => '2001-10-22', 'email' => 'maria.santos@email.com',
        'contact_number' => '09189876543', 'employment_status' => 'Employed', 'employment_form' => 'Government',
        'employment_stage' => 'Local', 'testimonial' => 'Thanks to the advanced pastry course, I qualified for a pastry chef promotion at a major hotel chain here in Manila.',
        'programs' => [['title' => 'ADV. BREAD AND PASTRY PRODUCTION', 'cert' => 'NCII', 'year' => 2025]]
    ],
    [
        'first_name' => 'Mark', 'middle_name' => 'Castro', 'last_name' => 'Bautista',
        'username' => 'mark.bautista', 'birthday' => '2003-02-15', 'email' => 'mark.bautista@email.com',
        'contact_number' => '09224567890', 'employment_status' => 'Unemployed', 'employment_form' => null,
        'employment_stage' => null, 'testimonial' => 'The programming fundamentals I learned gave me a concrete baseline to pass standard enterprise tech stack assessments.',
        'programs' => [['title' => 'COMPUTER PROGRAMMING', 'cert' => 'None', 'year' => 2026]]
    ],
    [
        'first_name' => 'Sarah', 'middle_name' => 'Alvarez', 'last_name' => 'Gomez',
        'username' => 'sarah.gomez', 'birthday' => '1995-08-30', 'email' => 'sarah.gomez@email.com',
        'contact_number' => '09153334444', 'employment_status' => 'Employed', 'employment_form' => 'Freelancer',
        'employment_stage' => 'Local', 'testimonial' => 'Combining cosmetology with event management allowed me to start my own bridal beauty enterprise, catering to major regional wedding spots.',
        'programs' => [
            ['title' => 'COSMETOLOGY', 'cert' => 'None', 'year' => 2023],
            ['title' => 'EVENTS MANAGEMENT', 'cert' => 'None', 'year' => 2024]
        ]
    ],
    [
        'first_name' => 'John', 'middle_name' => 'Michael', 'last_name' => 'Doe',
        'username' => 'john.doe', 'birthday' => '2000-12-05', 'email' => 'john.doe@email.com',
        'contact_number' => '09998887777', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Abroad', 'testimonial' => 'The precise automotive diagnostic skills I trained on got me hired in a high-paying mechanical firm stationed in Dubai.',
        'programs' => [['title' => 'AUTOMOTIVE SERVICING', 'cert' => 'NCI', 'year' => 2024]]
    ],
    [
        'first_name' => 'Elena', 'middle_name' => 'Soriano', 'last_name' => 'Villanueva',
        'username' => 'elena.villanueva', 'birthday' => '1999-04-18', 'email' => 'elena.v@email.com',
        'contact_number' => '09164445555', 'employment_status' => 'Employed', 'employment_form' => 'Government',
        'employment_stage' => 'Local', 'testimonial' => 'I am currently managing the bookkeeping books for a local government agency; the rigorous certification training gave me complete competence.',
        'programs' => [['title' => 'BOOKKEEPING', 'cert' => 'NCIII', 'year' => 2023]]
    ],
    [
        'first_name' => 'Paolo', 'middle_name' => 'Mendoza', 'last_name' => 'Aquino',
        'username' => 'paolo.aquino', 'birthday' => '2002-07-14', 'email' => 'paolo.aquino@email.com',
        'contact_number' => '09273331122', 'employment_status' => 'Unemployed', 'employment_form' => null,
        'employment_stage' => null, 'testimonial' => 'The CAD introductory guidelines provided a clean framework for reading architectural drafts during engineering internships.',
        'programs' => [['title' => 'BASIC COMPUTER-AIDED DESIGN & DRAFTING (Introduction)', 'cert' => 'None', 'year' => 2025]]
    ],
    [
        'first_name' => 'Rachel', 'middle_name' => '', 'last_name' => 'Lim',
        'username' => 'rachel.lim', 'birthday' => '1997-01-25', 'email' => 'rachel.lim@email.com',
        'contact_number' => '09458889900', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Our food preservation certificate allowed our local manufacturing startup to safely secure commercial FDA distribution approval.',
        'programs' => [['title' => 'FOOD PROCESSING AND PRESERVATION', 'cert' => 'NCII', 'year' => 2022]]
    ],
    [
        'first_name' => 'Christian', 'middle_name' => 'Pascual', 'last_name' => 'Reyes',
        'username' => 'christian.reyes', 'birthday' => '2004-11-03', 'email' => 'christian.reyes@email.com',
        'contact_number' => '09057776655', 'employment_status' => 'Unemployed', 'employment_form' => null,
        'employment_stage' => null, 'testimonial' => 'The commercial HVAC units training modules matches real equipment layouts perfectly, easing field evaluations.',
        'programs' => [['title' => 'REFRIGERATION AND AIRCONDITIONING SERVICING', 'cert' => 'None', 'year' => 2026]]
    ],
    [
        'first_name' => 'Althea', 'middle_name' => 'Cruz', 'last_name' => 'Mendoza',
        'username' => 'althea.mendoza', 'birthday' => '2001-09-09', 'email' => 'althea.mendoza@email.com',
        'contact_number' => '09192223344', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Our electrical installation baseline course permitted me to quickly qualify for advanced facility building maintenance tracks.',
        'programs' => [['title' => 'ELECTRICAL INSTALLATION AND MAINTENANCE', 'cert' => 'NCII', 'year' => 2024]]
    ],
    [
        'first_name' => 'Joseph', 'middle_name' => 'Santos', 'last_name' => 'Pineda',
        'username' => 'joseph.pineda', 'birthday' => '1996-03-21', 'email' => 'joseph.pineda@email.com',
        'contact_number' => '09121112222', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Learning advanced diesel diagnosis boosted my workflow repair speed, translating to monthly commission bonuses.',
        'programs' => [['title' => 'AUTOMOTIVE GAS/DIESEL ENGINE REPAIR', 'cert' => 'NCII', 'year' => 2023]]
    ],
    [
        'first_name' => 'Grace', 'middle_name' => 'Dumandan', 'last_name' => 'Tolentino',
        'username' => 'grace.tolentino', 'birthday' => '1998-11-12', 'email' => 'grace.t@email.com',
        'contact_number' => '09164443333', 'employment_status' => 'Employed', 'employment_form' => 'Freelancer',
        'employment_stage' => 'Local', 'testimonial' => 'I successfully manage home baking custom distributions utilizing skills honed in the Baking and Food Processing track.',
        'programs' => [['title' => 'BAKING AND FOOD PROCESSING', 'cert' => 'None', 'year' => 2024]]
    ],
    [
        'first_name' => 'Kenneth', 'middle_name' => 'Tan', 'last_name' => 'Uy',
        'username' => 'kenneth.uy', 'birthday' => '2000-06-17', 'email' => 'kenneth.uy@email.com',
        'contact_number' => '09228887766', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Abroad', 'testimonial' => 'Bartending certification protocols permitted me to pass international cruise line evaluations swiftly.',
        'programs' => [['title' => 'BARTENDING', 'cert' => 'NCII', 'year' => 2023]]
    ],
    [
        'first_name' => 'Michelle', 'middle_name' => 'Rios', 'last_name' => 'Garcia',
        'username' => 'michelle.garcia', 'birthday' => '1994-01-29', 'email' => 'mich.garcia@email.com',
        'contact_number' => '09085554433', 'employment_status' => 'Employed', 'employment_form' => 'Freelancer',
        'employment_stage' => 'Local', 'testimonial' => 'The accounting and entrepreneurship training structure helped me organize and scale my online distribution inventory workflow controls safely.',
        'programs' => [['title' => 'BASIC ACCOUNTING AND ENTREPRENEURSHIP', 'cert' => 'None', 'year' => 2022]]
    ],
    [
        'first_name' => 'Ramon', 'middle_name' => 'Beltran', 'last_name' => 'Diaz',
        'username' => 'ramon.diaz', 'birthday' => '2002-05-04', 'email' => 'ramon.diaz@email.com',
        'contact_number' => '09351119999', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'The CSS structural methods helped me get hired as an internal desktop support desk manager for an urban corporate workspace branch.',
        'programs' => [['title' => 'COMPUTER SYSTEM SERVICING', 'cert' => 'NCII', 'year' => 2025]]
    ],
    [
        'first_name' => 'Stephanie', 'middle_name' => '', 'last_name' => 'Flores',
        'username' => 'steph.flores', 'birthday' => '1997-09-15', 'email' => 'steph.flores@email.com',
        'contact_number' => '09194448888', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Advanced CAD parameters unlocked a drafting support role within a highly competitive engineering group.',
        'programs' => [['title' => 'COMPUTER-AIDED DESIGN w/ APPLICATION (Advanced)', 'cert' => 'None', 'year' => 2024]]
    ],
    [
        'first_name' => 'Arnel', 'middle_name' => 'Gaza', 'last_name' => 'Pascual',
        'username' => 'arnel.pascual', 'birthday' => '1999-02-28', 'email' => 'arnel.pascual@email.com',
        'contact_number' => '09157773322', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'The rigorous cookery kitchen standard operations modules directly prepared me for high-volume service operations.',
        'programs' => [['title' => 'COOKERY', 'cert' => 'NCII', 'year' => 2023]]
    ],
    [
        'first_name' => 'Liza', 'middle_name' => 'Mariano', 'last_name' => 'Enriquez',
        'username' => 'liza.enriquez', 'birthday' => '2001-08-08', 'email' => 'liza.e@email.com',
        'contact_number' => '09472225544', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Abroad', 'testimonial' => 'Culinary arts methods allowed me to land an entry-level preparation station position in an upscale restaurant group out in Singapore.',
        'programs' => [['title' => 'CULINARY ARTS', 'cert' => 'NCII', 'year' => 2024]]
    ],
    [
        'first_name' => 'Danilo', 'middle_name' => 'Vega', 'last_name' => 'Gomez',
        'username' => 'danilo.gomez', 'birthday' => '1993-12-12', 'email' => 'danilo.g@email.com',
        'contact_number' => '09183332211', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Drafting and basic blueprint reading modules speeded up my alignment verification benchmarks across commercial sites.',
        'programs' => [['title' => 'DRAFTING WITH BASIC CAD', 'cert' => 'None', 'year' => 2022]]
    ],
    [
        'first_name' => 'Camille', 'middle_name' => 'Sotto', 'last_name' => 'Reyes',
        'username' => 'camille.reyes', 'birthday' => '2003-04-23', 'email' => 'camille.r@email.com',
        'contact_number' => '09054449900', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Food and Beverage operations rules gave me top scores in customer-relations assessments across fast-paced hospitality groups.',
        'programs' => [['title' => 'FOOD AND BEVERAGE SERVICES', 'cert' => 'NCII', 'year' => 2025]]
    ],
    [
        'first_name' => 'Ferdinand', 'middle_name' => 'Luna', 'last_name' => 'Marcos',
        'username' => 'ferdie.marcos', 'birthday' => '1996-07-19', 'email' => 'ferdie.luna@email.com',
        'contact_number' => '09278881111', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Electronics hardware board diagnostic tracks enabled me to transition seamlessly into automated warehouse sensor maintenance roles.',
        'programs' => [['title' => 'ELECTRONICS TECHNOLOGY', 'cert' => 'NCII', 'year' => 2023]]
    ],
    [
        'first_name' => 'Janice', 'middle_name' => 'Ocampo', 'last_name' => 'Aquino',
        'username' => 'janice.aquino', 'birthday' => '2000-10-31', 'email' => 'janice.a@email.com',
        'contact_number' => '09172220099', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Emergency services training methods directly secured my enlistment verification within private building protection corps.',
        'programs' => [['title' => 'EMERGENCY SERVICES', 'cert' => 'None', 'year' => 2024]]
    ],
    [
        'first_name' => 'Patrick', 'middle_name' => 'Asuncion', 'last_name' => 'Cruz',
        'username' => 'patrick.cruz', 'birthday' => '1995-05-15', 'email' => 'pat.cruz@email.com',
        'contact_number' => '09165551122', 'employment_status' => 'Employed', 'employment_form' => 'Freelancer',
        'employment_stage' => 'Local', 'testimonial' => 'Garments design techniques enabled me to offer precise customized uniform patterns directly to startup corporate outfits.',
        'programs' => [['title' => 'GARMENTS AND FASHION DESIGN', 'cert' => 'None', 'year' => 2022]]
    ],
    [
        'first_name' => 'Nikki', 'middle_name' => 'Vargas', 'last_name' => 'Salvador',
        'username' => 'nikki.salvador', 'birthday' => '1999-01-05', 'email' => 'nikki.s@email.com',
        'contact_number' => '09094447777', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Housekeeping training methodologies got me regularized inside luxury hotel chains within the initial evaluation phase.',
        'programs' => [['title' => 'HOUSEHOLD SERVICES/HOUSEKEEPING WITH HOTEL OPERATION', 'cert' => 'NCII', 'year' => 2023]]
    ],
    [
        'first_name' => 'Reynaldo', 'middle_name' => 'Cruz', 'last_name' => 'Santiago',
        'username' => 'rey.santiago', 'birthday' => '1992-11-20', 'email' => 'rey.santiago@email.com',
        'contact_number' => '09223334455', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Machine shop operations knowledge enabled me to advance from basic fabrication handler to high-precision equipment cutting tool setter.',
        'programs' => [['title' => 'MACHINE SHOP PRACTICE', 'cert' => 'NCII', 'year' => 2021]]
    ],
    [
        'first_name' => 'Angelica', 'middle_name' => 'Maza', 'last_name' => 'Soriano',
        'username' => 'angel.soriano', 'birthday' => '2001-06-30', 'email' => 'angel.s@email.com',
        'contact_number' => '09156662244', 'employment_status' => 'Employed', 'employment_form' => 'Freelancer',
        'employment_stage' => 'Local', 'testimonial' => 'Massage techniques and practical certifications opened steady client subscription structures across local health retreats.',
        'programs' => [['title' => 'REFLEXOLOGY / MASSAGE', 'cert' => 'None', 'year' => 2024]]
    ],
    [
        'first_name' => 'Jonathan', 'middle_name' => 'Alba', 'last_name' => 'Velasco',
        'username' => 'jon.velasco', 'birthday' => '1997-03-14', 'email' => 'jon.velasco@email.com',
        'contact_number' => '09193337766', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Welding training metrics gave me passing grade certifications for specialized commercial steel structure assemblies.',
        'programs' => [['title' => 'SHIELDED METAL ARC WELDING', 'cert' => 'NCII', 'year' => 2023]]
    ],
    [
        'first_name' => 'Erica', 'middle_name' => 'Pineda', 'last_name' => 'Valdez',
        'username' => 'erica.valdez', 'birthday' => '2002-09-18', 'email' => 'erica.v@email.com',
        'contact_number' => '09051118822', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Web page structures training helped me build the landing pages that scaled local retail store sales online.',
        'programs' => [['title' => 'WER PAGE DEVELOPMENT', 'cert' => 'None', 'year' => 2025]]
    ],
    [
        'first_name' => 'Jeffrey', 'middle_name' => 'Rios', 'last_name' => 'Manalo',
        'username' => 'jeff.manalo', 'birthday' => '1994-07-25', 'email' => 'jeff.manalo@email.com',
        'contact_number' => '09174441133', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Motorcycle servicing training allowed me to step into regional repair houses as a principal senior troubleshooter for heavy displacement bikes.',
        'programs' => [['title' => 'MOTORCYCLE AND SMALL ENGINE SERVICING', 'cert' => 'NCII', 'year' => 2022]]
    ],
    [
        'first_name' => 'Rochelle', 'middle_name' => 'Bautista', 'last_name' => 'Gomez',
        'username' => 'rochelle.gomez', 'birthday' => '2000-02-02', 'email' => 'roch.g@email.com',
        'contact_number' => '09327776655', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Basic computer office applications training enabled me to comfortably cross-skill into business data verification desk tasks.',
        'programs' => [['title' => 'BASIC COMPUTER', 'cert' => 'None', 'year' => 2024]]
    ],
    [
        'first_name' => 'Nicanor', 'middle_name' => 'Abad', 'last_name' => 'Santos',
        'username' => 'nic.santos', 'birthday' => '1991-04-10', 'email' => 'nic.santos@email.com',
        'contact_number' => '09168882244', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Motor and control circuits mastery helped me overhaul obsolete industrial conveyor systems, boosting facility run-time parameters.',
        'programs' => [['title' => 'MOTOR AND MOTOR CONTROL', 'cert' => 'NCII', 'year' => 2021]]
    ],
    [
        'first_name' => 'Dianne', 'middle_name' => 'Maliksi', 'last_name' => 'Quinto',
        'username' => 'dianne.quinto', 'birthday' => '1998-10-14', 'email' => 'dianne.q@email.com',
        'contact_number' => '09081114477', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Advanced baking operations modules unlocked artisan recipe testing functions within international food development corporations.',
        'programs' => [['title' => 'ADVANCE BAKING', 'cert' => 'None', 'year' => 2023]]
    ],
    [
        'first_name' => 'Paquito', 'middle_name' => 'Diaz', 'last_name' => 'Ramos',
        'username' => 'paquito.ramos', 'birthday' => '1995-12-25', 'email' => 'paquito.r@email.com',
        'contact_number' => '09153330099', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Food processing techniques enabled me to take over high-volume assembly compliance operations inside processing factories.',
        'programs' => [['title' => 'FOOD PROCESSING', 'cert' => 'NCII', 'year' => 2023]]
    ],
    [
        'first_name' => 'Kristine', 'middle_name' => 'Alvarez', 'last_name' => 'Mendoza',
        'username' => 'kristine.m', 'birthday' => '2001-05-19', 'email' => 'kristine.m@email.com',
        'contact_number' => '09176663300', 'employment_status' => 'Unemployed', 'employment_form' => null,
        'employment_stage' => null, 'testimonial' => 'Baking foundational concepts provided complete readiness parameters to launch future catering micro-enterprises.',
        'programs' => [['title' => 'BAKING', 'cert' => 'None', 'year' => 2025]]
    ],
    [
        'first_name' => 'Benedict', 'middle_name' => 'Tan', 'last_name' => 'Co',
        'username' => 'benedict.co', 'birthday' => '1999-07-07', 'email' => 'ben.co@email.com',
        'contact_number' => '09225559988', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Computer hardware repair concepts allowed me to execute contracted hardware refurbishment cycles across network support hubs.',
        'programs' => [['title' => 'COMPUTER HARDWARE', 'cert' => 'None', 'year' => 2024]]
    ],
    [
        'first_name' => 'Rowena', 'middle_name' => 'Guanzon', 'last_name' => 'Castro',
        'username' => 'rowena.castro', 'birthday' => '1996-03-03', 'email' => 'row.castro@email.com',
        'contact_number' => '09054441111', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Advanced culinary studies refined our restaurant recipe calculations, saving our team thousands in raw kitchen asset wastes.',
        'programs' => [['title' => 'ADV. CULINARY ARTS', 'cert' => 'None', 'year' => 2023]]
    ],
    [
        'first_name' => 'Arthur', 'middle_name' => 'Perez', 'last_name' => 'Turingan',
        'username' => 'arthur.t', 'birthday' => '2002-11-11', 'email' => 'arthur.t@email.com',
        'contact_number' => '09471114422', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Culinary preparation techniques helped me secure quick entry into fine dining teams right around the metropolitan region.',
        'programs' => [['title' => 'CULINARY', 'cert' => 'None', 'year' => 2025]]
    ],
    [
        'first_name' => 'Jovito', 'middle_name' => 'Salonga', 'last_name' => 'Reyes',
        'username' => 'jovito.reyes', 'birthday' => '1993-08-20', 'email' => 'jovito.r@email.com',
        'contact_number' => '09198884433', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Breads production frameworks allowed me to establish a neighborhood distribution store that now operates consistently every morning.',
        'programs' => [['title' => 'BREAD AND PASTRY PRODUCTION', 'cert' => 'NCII', 'year' => 2022]]
    ],
    [
        'first_name' => 'Maricel', 'middle_name' => 'Soriano', 'last_name' => 'Cruz',
        'username' => 'maricel.cruz', 'birthday' => '1997-04-16', 'email' => 'maricel.c@email.com',
        'contact_number' => '09159998811', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'The comprehensive housekeeping training metrics enabled me to systematically pass hospitality auditing controls without warnings.',
        'programs' => [['title' => 'HOUSEHOLD SERVICES/HOUSEKEEPING WITH HOTEL OPERATION', 'cert' => 'NCII', 'year' => 2024]]
    ],
    [
        'first_name' => 'Rodolfo', 'middle_name' => 'Quizon', 'last_name' => 'Dolphy',
        'username' => 'rodolfo.q', 'birthday' => '1994-05-25', 'email' => 'rodolfo.q@email.com',
        'contact_number' => '09275553311', 'employment_status' => 'Employed', 'employment_form' => 'Freelancer',
        'employment_stage' => 'Local', 'testimonial' => 'Events management coordination modules helped me construct professional wedding coordination timelines for premium clients.',
        'programs' => [['title' => 'EVENTS MANAGEMENT', 'cert' => 'None', 'year' => 2023]]
    ],
    // Multi-program accounts padding remainder up to 50
    [
        'first_name' => 'Gilbert', 'middle_name' => 'Sison', 'last_name' => 'Gomez',
        'username' => 'gilbert.gomez', 'birthday' => '1998-01-12', 'email' => 'gilbert.g@email.com',
        'contact_number' => '09163339944', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Having both programming and hardware backgrounds qualified me uniquely for localized embedded systems maintenance jobs.',
        'programs' => [
            ['title' => 'COMPUTER PROGRAMMING', 'cert' => 'None', 'year' => 2024],
            ['title' => 'COMPUTER HARDWARE', 'cert' => 'None', 'year' => 2024]
        ]
    ],
    [
        'first_name' => 'Nenita', 'middle_name' => 'Abad', 'last_name' => 'Villanueva',
        'username' => 'nenita.v', 'birthday' => '1995-09-09', 'email' => 'nenita.v@email.com',
        'contact_number' => '09175552288', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'The joint bookkeeping and accounting metrics authorized me to pass corporate internal financial analyst entry exams easily.',
        'programs' => [
            ['title' => 'BOOKKEEPING', 'cert' => 'NCIII', 'year' => 2023],
            ['title' => 'BASIC ACCOUNTING AND ENTREPRENEURSHIP', 'cert' => 'None', 'year' => 2024]
        ]
    ],
    [
        'first_name' => 'Orlando', 'middle_name' => 'Pineda', 'last_name' => 'Mercado',
        'username' => 'orland.m', 'birthday' => '1997-06-21', 'email' => 'orland.m@email.com',
        'contact_number' => '09194440055', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Abroad', 'testimonial' => 'Secured high-paying contract structures out on regional vessels because of dual credentials in welding and small motor maintenance.',
        'programs' => [
            ['title' => 'SHIELDED METAL ARC WELDING', 'cert' => 'NCII', 'year' => 2022],
            ['title' => 'MOTORCYCLE AND SMALL ENGINE SERVICING', 'cert' => 'NCII', 'year' => 2023]
        ]
    ],
    [
        'first_name' => 'Patricia', 'middle_name' => 'Yuzon', 'last_name' => 'Evangelista',
        'username' => 'pat.e', 'birthday' => '2001-02-14', 'email' => 'pat.e@email.com',
        'contact_number' => '09056661133', 'employment_status' => 'Employed', 'employment_form' => 'Freelancer',
        'employment_stage' => 'Local', 'testimonial' => 'Web asset development combined with basic computing methods optimized our service dispatch operations time parameters.',
        'programs' => [
            ['title' => 'WER PAGE DEVELOPMENT', 'cert' => 'None', 'year' => 2025],
            ['title' => 'BASIC COMPUTER', 'cert' => 'None', 'year' => 2025]
        ]
    ],
    [
        'first_name' => 'Quintin', 'middle_name' => 'Daza', 'last_name' => 'Ventura',
        'username' => 'quintin.v', 'birthday' => '1994-08-30', 'email' => 'quintin.v@email.com',
        'contact_number' => '09227773300', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'The advanced tracking protocols for automotive diesel platforms allowed me to lead regional commercial freight garage repairs.',
        'programs' => [
            ['title' => 'AUTOMOTIVE GAS/DIESEL ENGINE REPAIR', 'cert' => 'NCII', 'year' => 2023],
            ['title' => 'AUTOMOTIVE SERVICING', 'cert' => 'NCI', 'year' => 2024]
        ]
    ],
    [
        'first_name' => 'Renato', 'middle_name' => 'Sereno', 'last_name' => 'Corona',
        'username' => 'renato.c', 'birthday' => '1996-11-04', 'email' => 'renato.c@email.com',
        'contact_number' => '09154449922', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'The combined electrical and motor setup configurations streamlined our factory assembly automation speeds significantly.',
        'programs' => [
            ['title' => 'ELECTRICAL INSTALLATION AND MAINTENANCE', 'cert' => 'NCII', 'year' => 2023],
            ['title' => 'MOTOR AND MOTOR CONTROL', 'cert' => 'NCII', 'year' => 2024]
        ]
    ],
    [
        'first_name' => 'Sonia', 'middle_name' => 'Alba', 'last_name' => 'Braganza',
        'username' => 'sonia.b', 'birthday' => '2000-04-20', 'email' => 'sonia.b@email.com',
        'contact_number' => '09083335511', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'Mastering foundational and advanced baking techniques directly qualified me to head our bakery chain R&D division.',
        'programs' => [
            ['title' => 'BAKING', 'cert' => 'None', 'year' => 2024],
            ['title' => 'ADVANCE BAKING', 'cert' => 'None', 'year' => 2025]
        ]
    ],
    [
        'first_name' => 'Teodoro', 'middle_name' => 'Locsin', 'last_name' => 'Teddy',
        'username' => 'teodoro.t', 'birthday' => '1993-01-15', 'email' => 'teodoro.t@email.com',
        'contact_number' => '09172228844', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'The structural techniques taught across both drafting tiers gave me instant access into enterprise structural mapping circles.',
        'programs' => [
            ['title' => 'DRAFTING WITH BASIC CAD', 'cert' => 'None', 'year' => 2022],
            ['title' => 'COMPUTER-AIDED DESIGN w/ APPLICATION (Advanced)', 'cert' => 'None', 'year' => 2023]
        ]
    ],
    [
        'first_name' => 'Ursula', 'middle_name' => 'Concepcion', 'last_name' => 'Perez',
        'username' => 'ursula.p', 'birthday' => '1999-05-17', 'email' => 'ursula.p@email.com',
        'contact_number' => '09169993355', 'employment_status' => 'Employed', 'employment_form' => 'Private',
        'employment_stage' => 'Local', 'testimonial' => 'The combined culinary track allowed me to systematically calculate buffet food line costing indices with zero tracking error.',
        'programs' => [
            ['title' => 'CULINARY', 'cert' => 'None', 'year' => 2024],
            ['title' => 'ADV. CULINARY ARTS', 'cert' => 'None', 'year' => 2025]
        ]
    ],
    [
        'first_name' => 'Vicente', 'middle_name' => 'Lukas', 'last_name' => 'Alvarez',
        'username' => 'vicente.a', 'birthday' => '2002-12-25', 'email' => 'vicente.a@email.com',
        'contact_number' => '09458882211', 'employment_status' => 'Unemployed', 'employment_form' => null,
        'employment_stage' => null, 'testimonial' => 'The intense computer programming lab scenarios refined my processing and computational thinking parameters for the market.',
        'programs' => [['title' => 'COMPUTER PROGRAMMING', 'cert' => 'None', 'year' => 2026]]
    ]
];

echo "<h3>EARIST SOP Expanded 50-Profile Alumni Seeder</h3><hr>";

foreach ($mock_alumni as $data) {
    $clean_last_name = str_replace(' ', '', $data['last_name']);
    $raw_password = strtoupper($clean_last_name);
    $hashed_password = password_hash($raw_password, PASSWORD_BCRYPT);
    $middle_name = !empty($data['middle_name']) ? $data['middle_name'] : null;

    $check = $conn->prepare("SELECT id FROM alumni WHERE username = ? OR email = ?");
    $check->bind_param("ss", $data['username'], $data['email']);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        echo "⚠️ Skipping Alumnus: <b>{$data['username']}</b> (User exists)<br>";
        $check->close();
        continue;
    }
    $check->close();

    $stmt = $conn->prepare("INSERT INTO alumni (username, first_name, middle_name, last_name, birthday, email, contact_number, password, employment_status, employment_form, employment_stage, testimonial) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param(
        "ssssssssssss",
        $data['username'], $data['first_name'], $middle_name, $data['last_name'],
        $data['birthday'], $data['email'], $data['contact_number'], $hashed_password,
        $data['employment_status'], $data['employment_form'], $data['employment_stage'], $data['testimonial']
    );

    if ($stmt->execute()) {
        $alumni_id = $conn->insert_id;
        
        $clean_last = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $data['last_name']));
        $clean_first = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $data['first_name']));
        $user_folder = $alumni_id . "_" . $clean_last . "_" . $clean_first;
        
        $profile_dir = "uploads/profile/" . $user_folder . "/";
        if (!is_dir($profile_dir)) {
            mkdir($profile_dir, 0755, true);
        }
        
        $profile_img_name = "profile_" . time() . "_" . rand(10,99) . ".png";
        $final_profile_path = $profile_dir . $profile_img_name;
        copy($source_avatar, $final_profile_path);
        
        $update_img = $conn->prepare("UPDATE alumni SET image_path = ? WHERE id = ?");
        $update_img->bind_param("si", $final_profile_path, $alumni_id);
        $update_img->execute();
        $update_img->close();

        echo "✅ Created: <b>{$data['first_name']} {$data['last_name']}</b> (Pass: <code>{$raw_password}</code>)<br>";

        foreach ($data['programs'] as $prog) {
            $final_cert_path = null;

            if ($prog['cert'] !== 'None') {
                $clean_program = strtoupper(preg_replace('/[^A-Z0-9_]/', '_', str_replace(' ', '_', $prog['title'])));
                $clean_program = preg_replace('/__+/', '_', trim($clean_program, '_'));
                
                $cert_dir = "uploads/certificates/" . $user_folder . "/" . $prog['year'] . "/" . $clean_program . "/";
                if (!is_dir($cert_dir)) {
                    mkdir($cert_dir, 0755, true);
                }

                $cert_ext = pathinfo($source_cert, PATHINFO_EXTENSION);
                $cert_file_name = "CERT_" . $clean_last . "_" . rand(1000, 9999) . "." . $cert_ext;
                $final_cert_path = $cert_dir . $cert_file_name;
                copy($source_cert, $final_cert_path);
            }

            $prog_stmt = $conn->prepare("INSERT INTO alumni_programs (alumni_id, program_taken, tesda_certification, year_graduated, certificate_path) VALUES (?, ?, ?, ?, ?)");
            $prog_stmt->bind_param("issis", $alumni_id, $prog['title'], $prog['cert'], $prog['year'], $final_cert_path);
            $prog_stmt->execute();
            $prog_stmt->close();
            
            echo "&nbsp;&nbsp;&nbsp;&nbsp;🔹 <i>{$prog['title']} ({$prog['cert']})</i><br>";
        }
    } else {
        echo "❌ Insertion error: " . $conn->error . "<br>";
    }
    $stmt->close();
}

echo "<hr><p><b>Seeding successful!</b> 50 unique alumni tracking nodes populated into the portal database framework.</p>";
?>