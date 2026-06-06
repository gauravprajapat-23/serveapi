<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Service;
use Illuminate\Support\Facades\DB;

class ServiceDetailSeeder extends Seeder
{
    public function run(): void
    {
        $details = [
            'screen-replacement' => [
                'whats_included' => [
                    ['title' => 'OEM/Premium Screen', 'desc' => 'Factory-grade display with full color accuracy.'],
                    ['title' => 'Touch Calibration', 'desc' => 'Full touch sensitivity and gesture testing.'],
                    ['title' => 'Dust-Free Installation', 'desc' => 'Clean-room assembly to prevent debris.'],
                    ['title' => 'Post-Repair Diagnostic', 'desc' => 'Display, touch, and sensor verification.'],
                ],
                'process_steps' => [
                    ['title' => '1. Diagnosis', 'desc' => 'Full display health check and damage assessment.'],
                    ['title' => '2. Disassembly', 'desc' => 'Careful component removal with anti-static tools.'],
                    ['title' => '3. Replacement', 'desc' => 'Precision screen installation and bonding.'],
                    ['title' => '4. Certification', 'desc' => 'Quality testing and 90-day warranty card.'],
                ],
                'faq_items' => [
                    ['q' => 'How long does the screen replacement take?', 'a' => 'Typical duration is 30-60 minutes depending on the device model and complexity.'],
                    ['q' => 'Is there a warranty on the screen?', 'a' => 'Yes, all screen replacements come with a 90-day warranty covering parts and labor.'],
                    ['q' => 'Do you use original OEM screens?', 'a' => 'We offer both OEM and premium certified screens. You can choose your preference during booking.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago, Houston, Phoenix',
            ],
            'battery-replacement' => [
                'whats_included' => [
                    ['title' => 'OEM-Grade Battery Cell', 'desc' => 'Certified lithium-ion cell with safety rating.'],
                    ['title' => 'Health Diagnostics', 'desc' => 'Pre and post replacement battery analysis.'],
                    ['title' => 'Adhesive Replacement', 'desc' => 'New battery adhesive strips included.'],
                    ['title' => 'Performance Test', 'desc' => 'Charge cycle and drain test verification.'],
                ],
                'process_steps' => [
                    ['title' => '1. Diagnostics', 'desc' => 'Battery health score and drain analysis.'],
                    ['title' => '2. Removal', 'desc' => 'Safe battery extraction with heat tools.'],
                    ['title' => '3. Installation', 'desc' => 'New cell bonding and connector seating.'],
                    ['title' => '4. Testing', 'desc' => 'Charge cycle verification and reporting.'],
                ],
                'faq_items' => [
                    ['q' => 'How much battery life will I get back?', 'a' => 'Most devices return to 95-100% of their original battery capacity.'],
                    ['q' => 'Is the replacement battery safe?', 'a' => 'Yes, we use certified OEM-grade cells that meet safety standards.'],
                    ['q' => 'Will this void my warranty?', 'a' => 'We provide our own 90-day warranty. Manufacturer warranty may vary.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago, Houston, Phoenix, Dallas',
            ],
            'logic-board-repair' => [
                'whats_included' => [
                    ['title' => 'Microscope Diagnostics', 'desc' => '40x magnification circuit inspection.'],
                    ['title' => 'Component-Level Repair', 'desc' => 'IC, capacitor, and resistor replacement.'],
                    ['title' => 'Trace Repair', 'desc' => 'Broken circuit trace restoration.'],
                    ['title' => 'Post-Repair Testing', 'desc' => 'Full functionality verification.'],
                ],
                'process_steps' => [
                    ['title' => '1. Diagnosis', 'desc' => 'Microscope inspection and fault mapping.'],
                    ['title' => '2. Micro-Soldering', 'desc' => 'Precision component-level repair work.'],
                    ['title' => '3. Testing', 'desc' => 'Electrical testing and calibration.'],
                    ['title' => '4. Certification', 'desc' => 'Detailed repair report and warranty.'],
                ],
                'faq_items' => [
                    ['q' => 'What is micro-soldering?', 'a' => 'A precision repair technique using specialized tools under a microscope to fix tiny components on circuit boards.'],
                    ['q' => 'What devices do you repair?', 'a' => 'We repair all major smartphone brands including Apple, Samsung, Google, and more.'],
                    ['q' => 'Is there a warranty?', 'a' => 'Yes, all logic board repairs come with a 90-day warranty.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago',
            ],
            'motherboard-repair' => [
                'whats_included' => [
                    ['title' => 'Full Board Diagnostic', 'desc' => 'Complete electrical testing and fault mapping.'],
                    ['title' => 'Component Replacement', 'desc' => 'IC, capacitor, and MOSFET repair.'],
                    ['title' => 'Power Circuit Repair', 'desc' => 'VRM and power delivery restoration.'],
                    ['title' => 'Post-Repair Benchmark', 'desc' => 'Stress testing and thermal validation.'],
                ],
                'process_steps' => [
                    ['title' => '1. Diagnosis', 'desc' => 'Board-level electrical diagnostics.'],
                    ['title' => '2. Repair', 'desc' => 'Micro-soldering and component replacement.'],
                    ['title' => '3. Testing', 'desc' => 'Full system stress test and validation.'],
                    ['title' => '4. Certification', 'desc' => 'Detailed repair report and warranty.'],
                ],
                'faq_items' => [
                    ['q' => 'Which laptop brands do you repair?', 'a' => 'We service Dell, HP, Lenovo, ASUS, Apple MacBook, and all major brands.'],
                    ['q' => 'How long does motherboard repair take?', 'a' => 'Typically 2-4 hours depending on the complexity of the issue.'],
                    ['q' => 'Is the repair covered by warranty?', 'a' => 'Yes, all motherboard repairs include a 90-day warranty.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago, Houston, Phoenix, Dallas, San Francisco',
            ],
            'data-recovery' => [
                'whats_included' => [
                    ['title' => 'Free Assessment', 'desc' => 'Initial evaluation at no cost.'],
                    ['title' => 'Clean Room Recovery', 'desc' => 'ISO-certified clean room environment.'],
                    ['title' => 'All File Types', 'desc' => 'Documents, photos, videos, databases.'],
                    ['title' => 'Encrypted Drive Support', 'desc' => 'Recovery from encrypted storage.'],
                ],
                'process_steps' => [
                    ['title' => '1. Assessment', 'desc' => 'Drive evaluation and recovery estimate.'],
                    ['title' => '2. Extraction', 'desc' => 'Clean room data extraction process.'],
                    ['title' => '3. Reconstruction', 'desc' => 'File system rebuild and data verification.'],
                    ['title' => '4. Delivery', 'desc' => 'Secure data transfer on encrypted drive.'],
                ],
                'faq_items' => [
                    ['q' => 'What is the success rate?', 'a' => 'We achieve 95%+ recovery on mechanical drives and 90%+ on SSDs.'],
                    ['q' => 'How long does recovery take?', 'a' => 'Standard recovery takes 3-5 business days. Emergency service available.'],
                    ['q' => 'Is the assessment really free?', 'a' => 'Yes, we provide a free initial assessment with a detailed recovery estimate.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago, Houston',
            ],
            'performance-optimization' => [
                'whats_included' => [
                    ['title' => 'SSD Upgrade', 'desc' => 'NVMe or SATA SSD installation.'],
                    ['title' => 'RAM Upgrade', 'desc' => 'Memory expansion for better multitasking.'],
                    ['title' => 'Thermal Paste', 'desc' => 'Fresh thermal compound application.'],
                    ['title' => 'OS Optimization', 'desc' => 'System cleanup and startup optimization.'],
                ],
                'process_steps' => [
                    ['title' => '1. Assessment', 'desc' => 'Current performance benchmark.'],
                    ['title' => '2. Hardware Upgrade', 'desc' => 'SSD, RAM, and thermal paste.'],
                    ['title' => '3. Software Tuning', 'desc' => 'OS cleanup and driver updates.'],
                    ['title' => '4. Validation', 'desc' => 'Post-optimization speed test.'],
                ],
                'faq_items' => [
                    ['q' => 'How much faster will my computer be?', 'a' => 'Most users see 200-300% improvement in boot times and application loading.'],
                    ['q' => 'Do you provide the hardware?', 'a' => 'Yes, all hardware is included in the service price.'],
                    ['q' => 'Will this void my warranty?', 'a' => 'SSD and RAM upgrades typically do not void manufacturer warranties.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago, Houston, Phoenix, Dallas',
            ],
            'tv-led-replacement' => [
                'whats_included' => [
                    ['title' => 'Panel Assessment', 'desc' => 'Full display diagnostics and damage evaluation.'],
                    ['title' => 'LED Strip Replacement', 'desc' => 'Quality LED strips with warranty.'],
                    ['title' => 'Panel Reassembly', 'desc' => 'Careful resealing and alignment.'],
                    ['title' => 'Picture Quality Test', 'desc' => 'Color, brightness, and contrast calibration.'],
                ],
                'process_steps' => [
                    ['title' => '1. Diagnosis', 'desc' => 'Display panel and LED inspection.'],
                    ['title' => '2. Disassembly', 'desc' => 'Careful panel and backlight removal.'],
                    ['title' => '3. Replacement', 'desc' => 'LED strip or panel replacement.'],
                    ['title' => '4. Calibration', 'desc' => 'Picture quality tuning and testing.'],
                ],
                'faq_items' => [
                    ['q' => 'Which TV brands do you service?', 'a' => 'Samsung, LG, Sony, TCL, Hisense, and all major brands.'],
                    ['q' => 'Do you fix OLED burn-in?', 'a' => 'Yes, we offer OLED panel restoration and replacement services.'],
                    ['q' => 'How long does the repair take?', 'a' => 'Most LED replacements take 1-2 hours on-site.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago, Houston, Phoenix',
            ],
            'home-theater-setup' => [
                'whats_included' => [
                    ['title' => 'Site Assessment', 'desc' => 'Room layout and acoustics evaluation.'],
                    ['title' => 'Equipment Installation', 'desc' => 'Projector, speakers, and receiver setup.'],
                    ['title' => 'Acoustic Calibration', 'desc' => 'Professional audio tuning with DSP.'],
                    ['title' => 'Cable Management', 'desc' => 'Clean wire routing and concealment.'],
                ],
                'process_steps' => [
                    ['title' => '1. Planning', 'desc' => 'Room assessment and equipment selection.'],
                    ['title' => '2. Installation', 'desc' => 'Equipment mounting and wiring.'],
                    ['title' => '3. Calibration', 'desc' => 'Audio/video tuning and optimization.'],
                    ['title' => '4. Walkthrough', 'desc' => 'System demo and usage guide.'],
                ],
                'faq_items' => [
                    ['q' => 'What room sizes do you support?', 'a' => 'We service rooms from 100 sq ft to 1000+ sq ft.'],
                    ['q' => 'Do you provide equipment?', 'a' => 'We can source equipment or install your own. Consultation included.'],
                    ['q' => 'How long does setup take?', 'a' => 'Full home theater setup typically takes 4-8 hours.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago',
            ],
            'sound-system-repair' => [
                'whats_included' => [
                    ['title' => 'Audio Diagnostic', 'desc' => 'Full sound system health check.'],
                    ['title' => 'Driver Replacement', 'desc' => 'Speaker cone and voice coil repair.'],
                    ['title' => 'Amplifier Repair', 'desc' => 'Circuit board and component repair.'],
                    ['title' => 'Sound Calibration', 'desc' => 'Post-repair audio tuning.'],
                ],
                'process_steps' => [
                    ['title' => '1. Testing', 'desc' => 'Audio diagnostic and fault identification.'],
                    ['title' => '2. Repair', 'desc' => 'Component replacement and circuit repair.'],
                    ['title' => '3. Calibration', 'desc' => 'Sound quality tuning and verification.'],
                    ['title' => '4. Sign-off', 'desc' => 'Performance report and warranty.'],
                ],
                'faq_items' => [
                    ['q' => 'What audio brands do you repair?', 'a' => 'Bose, Sony, JBL, Sonos, Denon, and all major audio brands.'],
                    ['q' => 'Do you repair vintage audio equipment?', 'a' => 'Yes, we specialize in both modern and vintage audio equipment.'],
                    ['q' => 'Is there a warranty?', 'a' => 'Yes, all audio repairs come with a 90-day warranty.'],
                ],
                'cities_available' => 'New York, Los Angeles',
            ],
            'full-ac-servicing' => [
                'whats_included' => [
                    ['title' => 'Deep Chemical Coil Cleaning', 'desc' => 'Removes 99.9% of accumulated dust and allergens.'],
                    ['title' => 'Gas Level & Pressure Check', 'desc' => 'Optimizes coolant levels for peak performance.'],
                    ['title' => 'Drainage System Flush', 'desc' => 'Prevents leaks and mold growth in tray pipes.'],
                    ['title' => 'Electrical Safety Audit', 'desc' => 'Testing capacitors, wiring, and fan motor load.'],
                ],
                'process_steps' => [
                    ['title' => '1. Diagnosis', 'desc' => 'Full system health check before we start.'],
                    ['title' => '2. Cleaning', 'desc' => 'Intensive chemical & pressure treatment.'],
                    ['title' => '3. Testing', 'desc' => 'Calibration and air-flow verification.'],
                    ['title' => '4. Certification', 'desc' => 'Digital service report and warranty card.'],
                ],
                'faq_items' => [
                    ['q' => 'How long does the service take?', 'a' => 'Typical duration is between 90 to 120 minutes per unit, depending on the current condition and accessibility.'],
                    ['q' => 'Is there a warranty on the service?', 'a' => 'Yes, all Advanced services come with a 90-day peace-of-mind warranty covering parts and labor.'],
                    ['q' => 'Do you charge extra for gas refills?', 'a' => 'Topping up minor gas levels is included. If a full recharge is needed due to a leak, we will provide a quote after the diagnosis phase.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago, Houston, Phoenix, Dallas, San Francisco, Miami, Atlanta, Denver, Seattle, Portland',
            ],
            'ac-gas-refilling' => [
                'whats_included' => [
                    ['title' => 'Leak Detection', 'desc' => 'Pressure test before refilling.'],
                    ['title' => 'Gas Refilling', 'desc' => 'Premium refrigerant charging.'],
                    ['title' => 'Performance Check', 'desc' => 'Cooling efficiency verification.'],
                    ['title' => 'System Report', 'desc' => 'Digital service report.'],
                ],
                'process_steps' => [
                    ['title' => '1. Inspection', 'desc' => 'System pressure and leak check.'],
                    ['title' => '2. Refilling', 'desc' => 'Precise refrigerant charging.'],
                    ['title' => '3. Testing', 'desc' => 'Cooling performance verification.'],
                    ['title' => '4. Report', 'desc' => 'Service report and recommendations.'],
                ],
                'faq_items' => [
                    ['q' => 'What refrigerant do you use?', 'a' => 'We use manufacturer-approved refrigerants (R-32, R-410A, R-22) based on your AC model.'],
                    ['q' => 'How often should I refill gas?', 'a' => 'If your AC is losing cooling efficiency, it may need a refill. Normal operation doesn\'t require refilling.'],
                    ['q' => 'Do you check for leaks?', 'a' => 'Yes, we always perform a leak detection test before refilling.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago, Houston, Phoenix, Dallas',
            ],
            'ac-installation' => [
                'whats_included' => [
                    ['title' => 'Site Assessment', 'desc' => 'Room evaluation and unit sizing.'],
                    ['title' => 'Mounting & Piping', 'desc' => 'Indoor and outdoor unit installation.'],
                    ['title' => 'Electrical Work', 'desc' => 'Wiring and circuit connections.'],
                    ['title' => 'Commissioning', 'desc' => 'Full system test and handover.'],
                ],
                'process_steps' => [
                    ['title' => '1. Assessment', 'desc' => 'Room survey and unit recommendation.'],
                    ['title' => '2. Installation', 'desc' => 'Mounting, piping, and electrical.'],
                    ['title' => '3. Commissioning', 'desc' => 'System test and refrigerant charge.'],
                    ['title' => '4. Handover', 'desc' => 'Demo and 1-year warranty card.'],
                ],
                'faq_items' => [
                    ['q' => 'Do you help choose the right AC?', 'a' => 'Yes, our technicians assess your room size and recommend the optimal unit.'],
                    ['q' => 'How long does installation take?', 'a' => 'Standard installation takes 2-3 hours depending on the unit type.'],
                    ['q' => 'What warranty do you offer?', 'a' => 'We provide a 1-year installation warranty covering all workmanship.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago, Houston, Phoenix, Dallas, San Francisco',
            ],
            'smart-home-setup' => [
                'whats_included' => [
                    ['title' => 'Hub Configuration', 'desc' => 'Central control hub setup and pairing.'],
                    ['title' => 'Device Installation', 'desc' => 'Lights, sensors, and smart plugs.'],
                    ['title' => 'App Setup', 'desc' => 'Mobile app configuration and training.'],
                    ['title' => 'Network Optimization', 'desc' => 'WiFi coverage for smart devices.'],
                ],
                'process_steps' => [
                    ['title' => '1. Consultation', 'desc' => 'Home assessment and device selection.'],
                    ['title' => '2. Installation', 'desc' => 'Device mounting and wiring.'],
                    ['title' => '3. Configuration', 'desc' => 'Hub pairing and app setup.'],
                    ['title' => '4. Training', 'desc' => 'Usage walkthrough and tips.'],
                ],
                'faq_items' => [
                    ['q' => 'Which smart home platforms do you support?', 'a' => 'Alexa, Google Home, Apple HomeKit, SmartThings, and most IoT platforms.'],
                    ['q' => 'Do you provide the devices?', 'a' => 'We can source devices or install your own. Consultation is included.'],
                    ['q' => 'How long does setup take?', 'a' => 'Typically 2-4 hours depending on the number of devices.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago, Houston',
            ],
            'security-camera-installation' => [
                'whats_included' => [
                    ['title' => 'Site Survey', 'desc' => 'Optimal camera placement planning.'],
                    ['title' => 'Camera Mounting', 'desc' => 'Weatherproof installation and wiring.'],
                    ['title' => 'Cloud Setup', 'desc' => 'Remote viewing and storage configuration.'],
                    ['title' => 'Motion Detection', 'desc' => 'Alert zones and sensitivity tuning.'],
                ],
                'process_steps' => [
                    ['title' => '1. Survey', 'desc' => 'Camera placement and coverage planning.'],
                    ['title' => '2. Installation', 'desc' => 'Mounting, wiring, and power setup.'],
                    ['title' => '3. Configuration', 'desc' => 'Cloud, app, and motion detection.'],
                    ['title' => '4. Walkthrough', 'desc' => 'Remote viewing demo and tips.'],
                ],
                'faq_items' => [
                    ['q' => 'How many cameras do I need?', 'a' => 'Depends on your property size. We provide a free consultation to determine optimal coverage.'],
                    ['q' => 'Do you offer cloud storage?', 'a' => 'Yes, we set up cloud storage with your preferred provider (Ring, Nest, etc.).'],
                    ['q' => 'Is the installation weatherproof?', 'a' => 'Yes, all outdoor installations use weatherproof rated equipment and enclosures.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago, Houston, Phoenix',
            ],
            'washer-drum-repair' => [
                'whats_included' => [
                    ['title' => 'Noise Diagnostic', 'desc' => 'Source identification and severity check.'],
                    ['title' => 'Bearing Replacement', 'desc' => 'Premium bearing kit installation.'],
                    ['title' => 'Drum Realignment', 'desc' => 'Balance and centering adjustment.'],
                    ['title' => 'Test Wash Cycle', 'desc' => 'Full cycle verification.'],
                ],
                'process_steps' => [
                    ['title' => '1. Diagnosis', 'desc' => 'Noise source identification.'],
                    ['title' => '2. Disassembly', 'desc' => 'Drum and bearing access.'],
                    ['title' => '3. Repair', 'desc' => 'Bearing replacement and alignment.'],
                    ['title' => '4. Test', 'desc' => 'Full wash cycle verification.'],
                ],
                'faq_items' => [
                    ['q' => 'What causes drum noise?', 'a' => 'Most commonly worn bearings, damaged spider arms, or unbalanced loads.'],
                    ['q' => 'How long does drum repair take?', 'a' => 'Typically 1.5-2.5 hours depending on the machine type.'],
                    ['q' => 'Do you repair both front-load and top-load?', 'a' => 'Yes, we repair all washing machine types including front-load, top-load, and combo units.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago, Houston',
            ],
            'washing-machine-service' => [
                'whats_included' => [
                    ['title' => 'Drum Cleaning', 'desc' => 'Deep clean and sanitization.'],
                    ['title' => 'Filter Replacement', 'desc' => 'Lint and debris filter swap.'],
                    ['title' => 'Hose Inspection', 'desc' => 'Water inlet and drain hose check.'],
                    ['title' => 'Performance Test', 'desc' => 'Full cycle and leak test.'],
                ],
                'process_steps' => [
                    ['title' => '1. Inspection', 'desc' => 'Full machine assessment.'],
                    ['title' => '2. Cleaning', 'desc' => 'Drum, filter, and hose cleaning.'],
                    ['title' => '3. Testing', 'desc' => 'Wash and drain cycle verification.'],
                    ['title' => '4. Report', 'desc' => 'Maintenance report and tips.'],
                ],
                'faq_items' => [
                    ['q' => 'How often should I service my washer?', 'a' => 'We recommend professional servicing every 12-18 months for optimal performance.'],
                    ['q' => 'Do you clean the detergent dispenser?', 'a' => 'Yes, the dispenser is cleaned and descaled as part of the service.'],
                    ['q' => 'How long does the service take?', 'a' => 'A full service takes approximately 60-90 minutes.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago',
            ],
            'fridge-maintenance' => [
                'whats_included' => [
                    ['title' => 'Cooling System Check', 'desc' => 'Compressor and coolant inspection.'],
                    ['title' => 'Sensor Calibration', 'desc' => 'Temperature sensor accuracy test.'],
                    ['title' => 'Defrost Cycle Check', 'desc' => 'Heater and thermostat verification.'],
                    ['title' => 'Smart Panel Test', 'desc' => 'Display and control panel diagnostics.'],
                ],
                'process_steps' => [
                    ['title' => '1. Diagnostics', 'desc' => 'Cooling and sensor evaluation.'],
                    ['title' => '2. Calibration', 'desc' => 'Temperature and defrost tuning.'],
                    ['title' => '3. Cleaning', 'desc' => 'Coil cleaning and drain flush.'],
                    ['title' => '4. Report', 'desc' => 'Performance report and warranty.'],
                ],
                'faq_items' => [
                    ['q' => 'What fridge brands do you service?', 'a' => 'Samsung, LG, Whirlpool, GE, Bosch, and all major brands.'],
                    ['q' => 'How often should I maintain my fridge?', 'a' => 'We recommend professional maintenance every 12-18 months.'],
                    ['q' => 'Do you fix smart features?', 'a' => 'Yes, we troubleshoot WiFi connectivity, app integration, and smart panel issues.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago, Houston, Phoenix',
            ],
            'smart-fridge-calibration' => [
                'whats_included' => [
                    ['title' => 'Software Update', 'desc' => 'Latest firmware installation.'],
                    ['title' => 'System Diagnostics', 'desc' => 'Full electronic diagnostic.'],
                    ['title' => 'WiFi Calibration', 'desc' => 'Network connectivity optimization.'],
                    ['title' => 'App Integration', 'desc' => 'Mobile app setup and testing.'],
                ],
                'process_steps' => [
                    ['title' => '1. Diagnostic', 'desc' => 'System and connectivity check.'],
                    ['title' => '2. Update', 'desc' => 'Firmware and software updates.'],
                    ['title' => '3. Calibration', 'desc' => 'Smart feature configuration.'],
                    ['title' => '4. Testing', 'desc' => 'Full feature verification.'],
                ],
                'faq_items' => [
                    ['q' => 'What smart fridges do you support?', 'a' => 'Samsung Family Hub, LG InstaView, GE Profile, and all Wi-Fi enabled fridges.'],
                    ['q' => 'Do I need to be home for the service?', 'a' => 'Yes, we need access to the fridge and your WiFi network for calibration.'],
                    ['q' => 'How long does calibration take?', 'a' => 'Typically 45-60 minutes.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago',
            ],
            'console-repair' => [
                'whats_included' => [
                    ['title' => 'Thermal Diagnostic', 'desc' => 'Temperature and airflow analysis.'],
                    ['title' => 'Fan & Heatsink Clean', 'desc' => 'Deep cleaning and thermal paste.'],
                    ['title' => 'Port Repair', 'desc' => 'HDMI, USB, and power port fixes.'],
                    ['title' => 'Performance Test', 'desc' => 'Game load and rendering test.'],
                ],
                'process_steps' => [
                    ['title' => '1. Diagnostic', 'desc' => 'Full system health check.'],
                    ['title' => '2. Repair', 'desc' => 'Component replacement or cleaning.'],
                    ['title' => '3. Testing', 'desc' => 'Game performance validation.'],
                    ['title' => '4. Report', 'desc' => 'Repair summary and warranty.'],
                ],
                'faq_items' => [
                    ['q' => 'Which consoles do you repair?', 'a' => 'PS5, PS4, Xbox Series X/S, Xbox One, Nintendo Switch, and Steam Deck.'],
                    ['q' => 'Do you fix overheating issues?', 'a' => 'Yes, overheating is our most common repair. We clean fans, replace thermal paste, and check ventilation.'],
                    ['q' => 'How long does repair take?', 'a' => 'Most repairs are completed within 1-2 hours.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago, Houston, Phoenix, Dallas',
            ],
            'controller-repair' => [
                'whats_included' => [
                    ['title' => 'Drift Fix', 'desc' => 'Joystick calibration or replacement.'],
                    ['title' => 'Button Repair', 'desc' => 'Face, trigger, and bumper buttons.'],
                    ['title' => 'Connectivity Fix', 'desc' => 'Bluetooth and wireless pairing.'],
                    ['title' => 'Full Test', 'desc' => 'All buttons and sticks verification.'],
                ],
                'process_steps' => [
                    ['title' => '1. Diagnosis', 'desc' => 'Button and stick testing.'],
                    ['title' => '2. Repair', 'desc' => 'Component replacement or calibration.'],
                    ['title' => '3. Testing', 'desc' => 'Full input verification.'],
                    ['title' => '4. Handover', 'desc' => 'Controller sanitization and return.'],
                ],
                'faq_items' => [
                    ['q' => 'What controllers do you repair?', 'a' => 'DualSense, DualShock 4, Xbox controller, Pro Controller, and most third-party controllers.'],
                    ['q' => 'How long does controller repair take?', 'a' => 'Most repairs are done within 30-60 minutes.'],
                    ['q' => 'Is there a warranty?', 'a' => 'Yes, all controller repairs come with a 90-day warranty.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago, Houston',
            ],
            'camera-repair' => [
                'whats_included' => [
                    ['title' => 'Sensor Cleaning', 'desc' => 'Professional sensor swab and air cleaning.'],
                    ['title' => 'Shutter Repair', 'desc' => 'Mechanical shutter replacement or repair.'],
                    ['title' => 'Lens Calibration', 'desc' => 'AF accuracy and focus calibration.'],
                    ['title' => 'Firmware Update', 'desc' => 'Latest firmware installation.'],
                ],
                'process_steps' => [
                    ['title' => '1. Diagnostic', 'desc' => 'Full camera body and lens check.'],
                    ['title' => '2. Repair', 'desc' => 'Sensor, shutter, or electronics repair.'],
                    ['title' => '3. Calibration', 'desc' => 'AF and exposure calibration.'],
                    ['title' => '4. Test Shots', 'desc' => 'Quality verification with test images.'],
                ],
                'faq_items' => [
                    ['q' => 'What camera brands do you repair?', 'a' => 'Canon, Nikon, Sony, Fujifilm, Panasonic, Olympus, and all major brands.'],
                    ['q' => 'How long does camera repair take?', 'a' => 'Simple repairs take 1-2 days. Complex repairs may take 3-5 days.'],
                    ['q' => 'Do you offer loaner cameras?', 'a' => 'Yes, we offer loaner cameras for an additional fee during repair.'],
                ],
                'cities_available' => 'New York, Los Angeles, Chicago',
            ],
            'lens-cleaning-calibration' => [
                'whats_included' => [
                    ['title' => 'Optical Cleaning', 'desc' => 'Front and rear element cleaning.'],
                    ['title' => 'Coating Inspection', 'desc' => 'Lens coating condition assessment.'],
                    ['title' => 'AF Calibration', 'desc' => 'Autofocus accuracy tuning.'],
                    ['title' => 'Dust Removal', 'desc' => 'Internal dust particle removal.'],
                ],
                'process_steps' => [
                    ['title' => '1. Inspection', 'desc' => 'Lens condition and coating check.'],
                    ['title' => '2. Cleaning', 'desc' => 'Optical element cleaning.'],
                    ['title' => '3. Calibration', 'desc' => 'AF and focus accuracy tuning.'],
                    ['title' => '4. Test', 'desc' => 'Sharpness and contrast verification.'],
                ],
                'faq_items' => [
                    ['q' => 'What lens mounts do you service?', 'a' => 'Canon EF/RF, Nikon F/Z, Sony E, Fujifilm X, and all major mounts.'],
                    ['q' => 'How often should I have my lens cleaned?', 'a' => 'We recommend professional cleaning every 6-12 months for active photographers.'],
                    ['q' => 'Can you fix fungus on lenses?', 'a' => 'Yes, we offer lens fungus removal and coating restoration services.'],
                ],
                'cities_available' => 'New York, Los Angeles',
            ],
        ];

        foreach ($details as $slug => $data) {
            DB::table('services')->where('slug', $slug)->update($data);
        }

        $this->command->info('Updated ' . count($details) . ' services with rich detail data.');
    }
}
