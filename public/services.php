<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/helpers/security.php';
include __DIR__ . '/includes/header.php';

// SEO Meta Data for Services
$page_title = "Professional Tech Services";
$meta_description = "From web development to cybersecurity consulting, get professional technical solutions tailored to your specific project needs.";
$meta_keywords = "web development services, IT support, cybersecurity consulting, student project assistance, technical solutions";

$pdo = $GLOBALS['pdo'] ?? null;
$msg = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf()) {
        $msg = 'Invalid session token.';
    } elseif (!$pdo) {
        $msg = 'Database connection error. Please try again later.';
    } else {
        $now = time();
        if (isset($_SESSION['last_submit']) && ($now - $_SESSION['last_submit']) < 60) {
            $msg = 'Please wait at least 60 seconds before submitting another request.';
        } elseif (!empty($_POST['website'])) {
            $msg = 'Spam detected.';
        } else {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $service = trim($_POST['service'] ?? '');
            $whatsapp = trim($_POST['whatsapp_number'] ?? '');
            $preferred_time = trim($_POST['preferred_time'] ?? '');
            $details = trim($_POST['details'] ?? '');

            if (empty($name) || empty($email) || empty($service) || empty($whatsapp)) {
                $msg = 'Please fill in all required fields.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $msg = 'Please provide a valid email address.';
            } elseif (strlen($details) > 2000) {
                $msg = 'Project details are too long (max 2000 characters).';
            } elseif (!preg_match('/^(07|06)[0-9]{8}$/', $whatsapp)) {
                $msg = 'WhatsApp number must be 10 digits and start with 07 or 06.';
            } else {
                try {
                    $check = $pdo->prepare("SELECT name FROM services WHERE name = ?");
                    $check->execute([$service]);
                    if (!$check->fetch()) {
                        throw new Exception("Invalid service selected.");
                    }

                    $stmt = $pdo->prepare("INSERT INTO service_requests (name, email, service_type, whatsapp_number, preferred_time, details) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $email, $service, $whatsapp, $preferred_time, $details]);
                    
                    $success = true;
                    $msg = 'Thank you! Your request has been sent. We will contact you shortly.';
                    $_SESSION['last_submit'] = time();
                } catch (Exception $e) {
                    error_log("Service Request Error: " . $e->getMessage());
                    $msg = 'Error saving request. Please try again later.';
                }
            }
        }
    }
}

// Fetch services from DB with error handling
$services_list = [];
$services_error = '';
if ($pdo) {
    try {
        $services_list = $pdo->query("SELECT * FROM services")->fetchAll();
        if (!is_array($services_list)) $services_list = [];
    } catch (Exception $e) {
        $services_error = 'Unable to load services. Please try again later.';
    }
} else {
    $services_error = 'Database connection is not available.';
}
?>

<div class="section-title">
    <h2>Our <span class="neon-glow-text">Services</span></h2>
    <p class="muted">Professional tech solutions tailored to your needs.</p>
</div>

<?php if ($services_error): ?>
    <div class="alert alert-error service-request-message"><?= htmlspecialchars($services_error) ?></div>
<?php endif; ?>

<?php if (empty($services_list)): ?>
    <div class="services-grid">
        <div class="card service-card">
            <div class="icon-box" aria-hidden="true"><i class="fas fa-cog"></i></div>
            <h3 class="service-title">No services available</h3>
            <p class="service-desc">We're not showing any services right now. Please check back later or add services from the admin area.</p>
        </div>
    </div>
<?php else: ?>
    <div class="services-grid">
        <?php foreach($services_list as $s): ?>
        <div class="card service-card" data-service="<?= htmlspecialchars($s['name']) ?>">
            <div class="icon-box" aria-hidden="true"><i class="<?= htmlspecialchars($s['icon_class']) ?>"></i></div>
            <h3 class="service-title"><?= htmlspecialchars($s['name']) ?></h3>
            <p class="service-desc"><?= htmlspecialchars($s['description']) ?></p>
            <p class="service-price">Starting at <?= number_format($s['price'], 0) ?> TZS</p>
            
            <?php if (!empty($s['subservices'])): ?>
                <ul class="subservices-list">
                    <?php 
                    $subs = explode(',', $s['subservices']);
                    foreach($subs as $sub): 
                    ?>
                        <li><?= htmlspecialchars(trim($sub)) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <button type="button" class="btn btn-neon btn-full" onclick="selectService('<?= htmlspecialchars($s['name']) ?>')">Request this service</button>
        </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div id="request-form-container" class="card form-classic">
    <h2 class="text-center mb-3">Services <span class="neon-glow-text">Request Form</span></h2>
    <p class="muted text-center" style="margin-bottom: 30px; max-width: 800px; margin-left: auto; margin-right: auto;">
        Ready to bring your project to life? Fill out the form below with your project requirements. 
        Providing detailed information helps our technical experts evaluate your needs and prepare 
        a tailored solution specifically for you. We usually reach out within 24 hours.
    </p>
    <?php if ($msg): ?>
        <div class="alert <?= $success ? 'alert-success' : 'alert-error' ?> service-request-message"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    
    <form method="post" id="service-request-form">
        <?php echo csrf_field(); ?>

        <!-- Honeypot Field -->
        <input type="text" name="website" class="comment-form-honeypot" style="display:none" tabindex="-1" autocomplete="off">
        
        <div class="form-row">
            <div class="form-group">
                <label>Full Name</label>
                <input class="input" name="name" placeholder="Juma xxx" required />
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input class="input" name="email" type="email" placeholder="juma@xxx.com" required />
            </div>
        </div>
        
        <div class="form-group">
            <label>Selected Service Type</label>
            <select class="input" name="service" id="service-select" required>
                <option value="">-- Choose a Service --</option>
                <?php foreach($services_list as $s): ?>
                    <option value="<?= htmlspecialchars($s['name']) ?>"><?= htmlspecialchars($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>WhatsApp Number</label>
                <!-- SECURITY: Ensures number matches the server-side regex -->
                <input class="input" name="whatsapp_number" type="tel" pattern="(07|06)[0-9]{8}" placeholder="07xxxxxxxx" required title="Phone number must start with 07 or 06 and be exactly 10 digits." />
            </div>
            <div class="form-group">
                <label>Preferred Contact Time</label>
                <select class="input" name="preferred_time">
                    <option value="Anytime">Anytime</option>
                    <option value="Morning (8AM - 12PM)">Morning (8AM - 12PM)</option>
                    <option value="Afternoon (12PM - 4PM)">Afternoon (12PM - 4PM)</option>
                    <option value="Evening (4PM - 8PM)">Evening (4PM - 8PM)</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label>Project Details / Requirements</label>
            <textarea class="input" name="details" placeholder="Please describe your specific needs..."></textarea>
        </div>

        <button class="btn btn-neon service-request-submit-btn">SUBMIT SECURE REQUEST</button>
    </form>
</div>

<script>
function selectService(name) { // Removed 'price' parameter as it's no longer used
    const select = document.getElementById('service-select');
    // try to select the matching option
    for (let i = 0; i < select.options.length; i++) {
        if (select.options[i].value === name) {
            select.selectedIndex = i;
            break;
        }
    }
    document.getElementById('request-form-container').scrollIntoView({ behavior: 'smooth' });
}
</script>

<?php 
include __DIR__ . '/includes/footer.php';