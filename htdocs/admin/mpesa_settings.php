<?php
require_once '../includes/session.php';
$session->requireRole(['admin']);

$db = Database::getInstance();
require_once '../api/mpesa.php';

$mpesa = new MpesaAPI();
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_credentials':
                $credentials = [
                    'mpesa_consumer_key' => trim($_POST['consumer_key']),
                    'mpesa_consumer_secret' => trim($_POST['consumer_secret']),
                    'mpesa_shortcode' => trim($_POST['shortcode']),
                    'mpesa_passkey' => trim($_POST['passkey']),
                    'mpesa_environment' => $_POST['environment']
                ];
                
                if ($mpesa->updateCredentials($credentials)) {
                    $message = '✅ M-Pesa credentials updated successfully';
                } else {
                    $error = '❌ Failed to update credentials';
                }
                break;
                
            case 'test_connection':
                $test = $mpesa->testConnection();
                if ($test['success']) {
                    $message = '✅ ' . $test['message'];
                } else {
                    $error = '❌ ' . $test['message'];
                }
                break;
        }
    }
}

// Get current settings
$settings = [];
$result = $db->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'mpesa_%'");
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// If no settings exist, pre-fill with sandbox credentials
if (empty($settings['mpesa_consumer_key'])) {
    $settings['mpesa_consumer_key'] = '8vakGnZJCvh02tpAZglCLkreOHMyKf3otFD5IbEU0wAyarXv';
    $settings['mpesa_consumer_secret'] = 'ER17UiWqR04EtEVnNwatzGep8B8AUQhPTGXorZgF1YcRG8SQNKBXGGd4XxZNMCiV';
    $settings['mpesa_shortcode'] = '174379';
    $settings['mpesa_passkey'] = 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919';
    $settings['mpesa_environment'] = 'sandbox';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>M-Pesa Settings - Dining Forge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            padding: 20px;
        }
        .settings-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
            border-bottom: none;
        }
        .card-header h4 {
            margin: 0;
            font-weight: 600;
        }
        .card-body {
            padding: 30px;
        }
        .form-label {
            font-weight: 500;
            color: #555;
        }
        .form-control, .form-select {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-action {
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 500;
            transition: all 0.3s;
        }
        .btn-action:hover {
            transform: translateY(-2px);
        }
        .btn-test {
            background: #17a2b8;
            color: white;
            border: none;
        }
        .btn-test:hover {
            background: #138496;
        }
        .btn-save {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            font-size: 1.1rem;
            width: 100%;
        }
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .config-summary {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }
        .config-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e9ecef;
        }
        .config-item:last-child {
            border-bottom: none;
        }
        .config-label {
            font-weight: 500;
            color: #6c757d;
        }
        .config-value {
            font-family: monospace;
            background: #e9ecef;
            padding: 3px 10px;
            border-radius: 5px;
        }
        .environment-badge {
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .badge-sandbox {
            background: #ffc107;
            color: #856404;
        }
        .badge-production {
            background: #28a745;
            color: white;
        }
        .info-box {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                
                <!-- Header with back button -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="text-white">⚙️ M-Pesa Configuration</h2>
                    <a href="dashboard.php" class="btn btn-light">
                        <i class="bi bi-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

                <!-- Main Settings Card -->
                <div class="settings-card">
                    <div class="card-header">
                        <h4><i class="bi bi-phone me-2"></i> M-Pesa API Settings</h4>
                        <p class="mb-0 text-white-50">Configure your M-Pesa integration credentials</p>
                    </div>
                    
                    <div class="card-body">
                        <!-- Status Messages -->
                        <?php if ($message): ?>
                            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
                                <i class="bi bi-check-circle-fill me-2"></i>
                                <?php echo $message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                                <?php echo $error; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <!-- Info Box -->
                        <div class="info-box">
                            <i class="bi bi-info-circle-fill text-primary me-2"></i>
                            <strong>Sandbox Mode Active</strong> - Using test credentials. No real money will be deducted.
                            <div class="mt-2 small">
                                <strong>Test Phone:</strong> <code>254708374149</code><br>
                                <strong>Callback URL:</strong> <code><?php echo MPESA_CALLBACK_URL; ?></code>
                            </div>
                        </div>

                        <!-- Action Buttons Row -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <form method="POST">
                                    <input type="hidden" name="action" value="test_connection">
                                    <button type="submit" class="btn btn-test btn-action w-100">
                                        <i class="bi bi-plug"></i> Test Connection
                                    </button>
                                </form>
                            </div>
                            <div class="col-md-6">
                                <a href="mpesa_diagnostic.php" class="btn btn-warning btn-action w-100">
                                    <i class="bi bi-shield-check"></i> Run Full Diagnostic
                                </a>
                            </div>
                        </div>

                        <!-- Credentials Form - PRE-FILLED WITH YOUR SANDBOX CREDENTIALS -->
                        <form method="POST" id="credentialsForm">
                            <input type="hidden" name="action" value="update_credentials">
                            
                            <div class="mb-3">
                                <label class="form-label">🌍 Environment</label>
                                <select name="environment" class="form-select">
                                    <option value="sandbox" <?php echo ($settings['mpesa_environment'] ?? 'sandbox') == 'sandbox' ? 'selected' : ''; ?>>
                                        🧪 Sandbox (Testing)
                                    </option>
                                    <option value="production" <?php echo ($settings['mpesa_environment'] ?? '') == 'production' ? 'selected' : ''; ?>>
                                        🚀 Production (Live)
                                    </option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">🔑 Consumer Key</label>
                                <input type="text" name="consumer_key" class="form-control" 
                                       value="<?php echo htmlspecialchars($settings['mpesa_consumer_key']); ?>" 
                                       placeholder="Enter your consumer key" required>
                                <small class="text-muted">From Safaricom Developer Portal</small>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">🔒 Consumer Secret</label>
                                <div class="input-group">
                                    <input type="password" name="consumer_secret" class="form-control" 
                                           value="<?php echo htmlspecialchars($settings['mpesa_consumer_secret']); ?>" 
                                           placeholder="Enter your consumer secret" required id="consumerSecret">
                                    <button class="btn btn-outline-secondary" type="button" onclick="toggleSecret()">
                                        <i class="bi bi-eye" id="toggleIcon"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">📱 Business Shortcode</label>
                                <input type="text" name="shortcode" class="form-control" 
                                       value="<?php echo htmlspecialchars($settings['mpesa_shortcode']); ?>" 
                                       placeholder="e.g., 174379" required>
                                <small class="text-muted">Paybill or Till number</small>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label">🔐 Passkey</label>
                                <input type="password" name="passkey" class="form-control" 
                                       value="<?php echo htmlspecialchars($settings['mpesa_passkey']); ?>" 
                                       placeholder="Enter your online passkey" required id="passkey">
                                <small class="text-muted">Online passkey for STK push</small>
                            </div>
                            
                            <button type="submit" class="btn btn-save">
                                <i class="bi bi-save"></i> Save Credentials
                            </button>
                        </form>

                        <!-- Current Configuration Summary -->
                        <div class="config-summary">
                            <h5 class="mb-3">📋 Current Configuration</h5>
                            
                            <div class="config-item">
                                <span class="config-label">Environment:</span>
                                <span class="environment-badge <?php echo ($settings['mpesa_environment'] ?? 'sandbox') == 'production' ? 'badge-production' : 'badge-sandbox'; ?>">
                                    <?php echo ucfirst($settings['mpesa_environment'] ?? 'sandbox'); ?>
                                </span>
                            </div>
                            
                            <div class="config-item">
                                <span class="config-label">Shortcode:</span>
                                <span class="config-value"><?php echo $settings['mpesa_shortcode']; ?></span>
                            </div>
                            
                            <div class="config-item">
                                <span class="config-label">Consumer Key:</span>
                                <span class="config-value"><?php echo substr($settings['mpesa_consumer_key'], 0, 10); ?>...<?php echo substr($settings['mpesa_consumer_key'], -5); ?></span>
                            </div>
                            
                            <div class="config-item">
                                <span class="config-label">Passkey:</span>
                                <span class="config-value">••••••••••••••••</span>
                            </div>
                            
                            <div class="config-item">
                                <span class="config-label">Callback URL:</span>
                                <span class="config-value"><small><?php echo MPESA_CALLBACK_URL; ?></small></span>
                            </div>
                        </div>

                        <!-- Test Instructions -->
                        <div class="mt-4 p-3 bg-light rounded">
                            <h6><i class="bi bi-question-circle"></i> Test Instructions</h6>
                            <p class="small text-muted mb-0">
                                <strong>1.</strong> Save these credentials<br>
                                <strong>2.</strong> Click "Test Connection" to verify<br>
                                <strong>3.</strong> Use test phone: <code>254708374149</code><br>
                                <strong>4.</strong> Make sure your callback URL is publicly accessible
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Toggle consumer secret visibility
    function toggleSecret() {
        const input = document.getElementById('consumerSecret');
        const icon = document.getElementById('toggleIcon');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    }

    // Form validation
    document.getElementById('credentialsForm')?.addEventListener('submit', function(e) {
        const consumerKey = document.querySelector('input[name="consumer_key"]').value.trim();
        const consumerSecret = document.querySelector('input[name="consumer_secret"]').value.trim();
        const shortcode = document.querySelector('input[name="shortcode"]').value.trim();
        const passkey = document.querySelector('input[name="passkey"]').value.trim();
        
        if (!consumerKey || !consumerSecret || !shortcode || !passkey) {
            e.preventDefault();
            alert('Please fill in all fields');
        }
    });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>