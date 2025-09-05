php<?php
$host = 'localhost'; // Assuming default; update if needed
$port = '5432';
$dbname = 'db2k5eo7bmppwp';
$user = 'uaosgoziu56jm';
$pass = 'i0yvztqo0dbe';

try {
    $conn = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Users table
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id SERIAL PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        phone VARCHAR(15) UNIQUE NOT NULL,
        pin VARCHAR(255) NOT NULL,
        balance DECIMAL(10,2) DEFAULT 0.00,
        twofa_secret VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->exec($sql);

    // Transactions table
    $sql = "CREATE TABLE IF NOT EXISTS transactions (
        id SERIAL PRIMARY KEY,
        user_id INTEGER REFERENCES users(id),
        type VARCHAR(20) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        to_from VARCHAR(100),
        description TEXT,
        date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        status VARCHAR(10) DEFAULT 'completed'
    )";
    $conn->exec($sql);

    // Scheduled transactions table
    $sql = "CREATE TABLE IF NOT EXISTS scheduled_transactions (
        id SERIAL PRIMARY KEY,
        user_id INTEGER REFERENCES users(id),
        type VARCHAR(20) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        to_from VARCHAR(100),
        description TEXT,
        scheduled_date TIMESTAMP,
        status VARCHAR(10) DEFAULT 'pending'
    )";
    $conn->exec($sql);

    echo "Database tables created successfully. Run this only once.";
} catch(PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
File: index.php
php<!DOCTYPE html>
<html lang="en">
<head>
    <title>EasyPay - Home</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 0; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); color: #333; }
        header { background: linear-gradient(90deg, #00a651 0%, #008c45 100%); color: white; padding: 50px 20px; text-align: center; box-shadow: 0 4px 10px rgba(0,0,0,0.2); }
        header h1 { font-size: 3em; margin: 0; text-shadow: 2px 2px 4px rgba(0,0,0,0.3); }
        header p { font-size: 1.5em; margin: 10px 0 0; }
        .container { max-width: 1200px; margin: 40px auto; padding: 20px; }
        .services { display: flex; flex-wrap: wrap; justify-content: space-around; gap: 30px; }
        .service { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 10px 20px rgba(0,0,0,0.1); text-align: center; width: 30%; transition: transform 0.3s ease, box-shadow 0.3s ease; }
        .service:hover { transform: translateY(-10px); box-shadow: 0 15px 30px rgba(0,0,0,0.15); }
        .service h2 { color: #00a651; font-size: 1.8em; margin-bottom: 15px; }
        .service p { font-size: 1.1em; margin-bottom: 20px; }
        button { background: linear-gradient(90deg, #00a651 0%, #008c45 100%); color: white; padding: 15px 30px; border: none; border-radius: 50px; cursor: pointer; font-size: 1.1em; transition: transform 0.3s, background 0.3s; }
        button:hover { transform: scale(1.05); background: linear-gradient(90deg, #008c45 0%, #006d36 100%); }
        @media (max-width: 768px) { .service { width: 80%; } }
    </style>
</head>
<body>
    <header>
        <h1>Welcome to EasyPay</h1>
        <p>Your secure digital payment and banking platform</p>
    </header>
    <div class="container">
        <div class="services">
            <div class="service">
                <h2>Money Transfer</h2>
                <p>Send and receive funds instantly or schedule for later.</p>
                <button onclick="window.location.href='login.php'">Transfer Now</button>
            </div>
            <div class="service">
                <h2>Bill Payments</h2>
                <p>Pay utilities, mobile recharges, and subscriptions easily.</p>
                <button onclick="window.location.href='login.php'">Pay Bills</button>
            </div>
            <div class="service">
                <h2>Digital Wallet</h2>
                <p>Manage your balance, deposit, and withdraw securely.</p>
                <button onclick="window.location.href='login.php'">Manage Wallet</button>
            </div>
        </div>
    </div>
    <script>
        // Basic JS for interactivity if needed
    </script>
</body>
</html>
File: signup.php
php<?php
session_start();
function generate_secret() {
    $secret = random_bytes(10); // 80 bits
    return base32_encode($secret);
}
function base32_encode($data) {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $output = '';
    $pos = 0;
    $stored_bits = 0;
    $stored_value = 0;
    $len = strlen($data);
    while ($pos < $len) {
        $stored_value = ($stored_value << 8) | ord($data[$pos]);
        $stored_bits += 8;
        $pos++;
        while ($stored_bits >= 5) {
            $stored_bits -= 5;
            $output .= $alphabet[$stored_value >> $stored_bits];
            $stored_value &= (1 << $stored_bits) - 1;
        }
    }
    if ($stored_bits > 0) {
        $output .= $alphabet[$stored_value << (5 - $stored_bits)];
    }
    return $output;
}
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $host = 'localhost';
    $port = '5432';
    $dbname = 'db2k5eo7bmppwp';
    $user = 'uaosgoziu56jm';
    $pass = 'i0yvztqo0dbe';
    try {
        $conn = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $pass);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $username = $_POST['username'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $pin = password_hash($_POST['pin'], PASSWORD_DEFAULT);
        $twofa_secret = generate_secret();
        $sql = "INSERT INTO users (username, email, password, phone, pin, twofa_secret) VALUES (:username, :email, :password, :phone, :pin, :twofa_secret)";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['username' => $username, 'email' => $email, 'password' => $password, 'phone' => $phone, 'pin' => $pin, 'twofa_secret' => $twofa_secret]);
        echo "Signup successful! Your 2FA secret is: $twofa_secret. Add it to your Authenticator app.";
        echo '<script>window.location.href="login.php"</script>';
    } catch(PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>EasyPay - Signup</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; margin: 0; padding: 0; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); }
        .container { max-width: 500px; margin: 100px auto; padding: 40px; background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #00a651; font-size: 2em; margin-bottom: 30px; }
        form { display: flex; flex-direction: column; gap: 20px; }
        input { padding: 15px; border: 1px solid #ddd; border-radius: 10px; font-size: 1em; transition: border 0.3s; }
        input:focus { border-color: #00a651; outline: none; }
        button { background: linear-gradient(90deg, #00a651 0%, #008c45 100%); color: white; padding: 15px; border: none; border-radius: 10px; cursor: pointer; font-size: 1.2em; transition: transform 0.3s; }
        button:hover { transform: scale(1.02); }
        @media (max-width: 768px) { .container { margin: 50px auto; padding: 20px; } }
    </style>
</head>
<body>
    <div class="container">
        <h2>Signup for EasyPay</h2>
        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="tel" name="phone" placeholder="Phone Number" required>
            <input type="password" name="password" placeholder="Password" required>
            <input type="password" name="pin" placeholder="4-Digit PIN for Transactions" required>
            <button type="submit">Signup</button>
        </form>
    </div>
    <script>
        // JS for form validation if needed
    </script>
</body>
</html>
File: login.php
php<?php
session_start();
function base32_decode($data) {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $output = '';
    $pos = 0;
    $stored_bits = 0;
    $stored_value = 0;
    $len = strlen($data);
    while ($pos < $len) {
        $bit_value = strpos($alphabet, strtoupper($data[$pos]));
        if ($bit_value === false) { $pos++; continue; }
        $stored_value = ($stored_value << 5) | $bit_value;
        $stored_bits += 5;
        $pos++;
        while ($stored_bits >= 8) {
            $stored_bits -= 8;
            $output .= chr($stored_value >> $stored_bits);
            $stored_value &= (1 << $stored_bits) - 1;
        }
    }
    return $output;
}
function get_totp($secret, $time = null) {
    if ($time === null) $time = time();
    $time = floor($time / 30);
    $secret = base32_decode($secret);
    $time = str_pad(pack('N', $time), 8, chr(0), STR_PAD_LEFT);
    $hash = hash_hmac('sha1', $time, $secret, true);
    $offset = ord(substr($hash, -1)) & 0x0F;
    $truncated = unpack('N', substr($hash, $offset, 4))[1];
    $truncated &= 0x7FFFFFFF;
    $truncated %= 1000000;
    return str_pad($truncated, 6, '0', STR_PAD_LEFT);
}
$host = 'localhost';
$port = '5432';
$dbname = 'db2k5eo7bmppwp';
$user = 'uaosgoziu56jm';
$pass = 'i0yvztqo0dbe';
$conn = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $pass);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$show_2fa = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['email']) && isset($_POST['password'])) {
        $sql = "SELECT * FROM users WHERE email = :email";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['email' => $_POST['email']]);
        $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user_data && password_verify($_POST['password'], $user_data['password'])) {
            $_SESSION['temp_user_id'] = $user_data['id'];
            $show_2fa = true;
        } else {
            $error = 'Invalid email or password';
        }
    } elseif (isset($_POST['twofa_code'])) {
        $sql = "SELECT twofa_secret FROM users WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['id' => $_SESSION['temp_user_id']]);
        $secret = $stmt->fetchColumn();
        if (get_totp($secret) === $_POST['twofa_code']) {
            $_SESSION['user_id'] = $_SESSION['temp_user_id'];
            unset($_SESSION['temp_user_id']);
            echo '<script>window.location.href="dashboard.php"</script>';
        } else {
            $error = 'Invalid 2FA code';
            $show_2fa = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>EasyPay - Login</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; margin: 0; padding: 0; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); }
        .container { max-width: 500px; margin: 100px auto; padding: 40px; background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #00a651; font-size: 2em; margin-bottom: 30px; }
        form { display: flex; flex-direction: column; gap: 20px; }
        input { padding: 15px; border: 1px solid #ddd; border-radius: 10px; font-size: 1em; transition: border 0.3s; }
        input:focus { border-color: #00a651; outline: none; }
        button { background: linear-gradient(90deg, #00a651 0%, #008c45 100%); color: white; padding: 15px; border: none; border-radius: 10px; cursor: pointer; font-size: 1.2em; transition: transform 0.3s; }
        button:hover { transform: scale(1.02); }
        .error { color: red; text-align: center; }
        @media (max-width: 768px) { .container { margin: 50px auto; padding: 20px; } }
    </style>
</head>
<body>
    <div class="container">
        <h2>Login to EasyPay</h2>
        <?php if ($error) echo "<p class='error'>$error</p>"; ?>
        <?php if (!$show_2fa): ?>
        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Login</button>
        </form>
        <?php else: ?>
        <form method="POST">
            <input type="text" name="twofa_code" placeholder="2FA Code" required maxlength="6">
            <button type="submit">Verify</button>
        </form>
        <?php endif; ?>
    </div>
    <script>
        // JS if needed
    </script>
</body>
</html>
File: dashboard.php
php<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    echo '<script>window.location.href="login.php"</script>';
    exit;
}
$host = 'localhost';
$port = '5432';
$dbname = 'db2k5eo7bmppwp';
$user = 'uaosgoziu56jm';
$pass = 'i0yvztqo0dbe';
$conn = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $pass);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
// Process scheduled transactions
$sql = "SELECT * FROM scheduled_transactions WHERE user_id = :user_id AND scheduled_date <= NOW() AND status = 'pending'";
$stmt = $conn->prepare($sql);
$stmt->execute(['user_id' => $_SESSION['user_id']]);
$scheduled = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($scheduled as $trans) {
    // Execute the transaction
    if ($trans['type'] == 'transfer') {
        // Simple fraud check: amount <= balance
        $bal_stmt = $conn->prepare("SELECT balance FROM users WHERE id = :id");
        $bal_stmt->execute(['id' => $_SESSION['user_id']]);
        $balance = $bal_stmt->fetchColumn();
        if ($trans['amount'] > $balance) continue; // Skip if insufficient
        // Find receiver
        $rec_stmt = $conn->prepare("SELECT id, balance FROM users WHERE phone = :phone OR username = :username");
        $rec_stmt->execute(['phone' => $trans['to_from'], 'username' => $trans['to_from']]);
        $receiver = $rec_stmt->fetch(PDO::FETCH_ASSOC);
        if ($receiver) {
            // Update balances
            $conn->prepare("UPDATE users SET balance = balance - :amount WHERE id = :id")->execute(['amount' => $trans['amount'], 'id' => $_SESSION['user_id']]);
            $conn->prepare("UPDATE users SET balance = balance + :amount WHERE id = :id")->execute(['amount' => $trans['amount'], 'id' => $receiver['id']]);
        }
    } // Add other types if needed
    // Log to transactions
    $log_sql = "INSERT INTO transactions (user_id, type, amount, to_from, description, status) VALUES (:user_id, :type, :amount, :to_from, :description, 'completed')";
    $conn->prepare($log_sql)->execute(['user_id' => $trans['user_id'], 'type' => $trans['type'], 'amount' => $trans['amount'], 'to_from' => $trans['to_from'], 'description' => $trans['description']]);
    // Update status
    $conn->prepare("UPDATE scheduled_transactions SET status = 'completed' WHERE id = :id")->execute(['id' => $trans['id']]);
}
// Get balance
$sql = "SELECT balance FROM users WHERE id = :id";
$stmt = $conn->prepare($sql);
$stmt->execute(['id' => $_SESSION['user_id']]);
$balance = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>EasyPay - Dashboard</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; margin: 0; padding: 0; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); }
        header { background: linear-gradient(90deg, #00a651 0%, #008c45 100%); color: white; padding: 30px; text-align: center; }
        .container { max-width: 1200px; margin: 40px auto; padding: 20px; display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px; }
        .card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 10px 20px rgba(0,0,0,0.1); text-align: center; transition: transform 0.3s; }
        .card:hover { transform: translateY(-5px); }
        .card h2 { color: #00a651; }
        .card p { font-size: 2em; color: #333; }
        button { background: linear-gradient(90deg, #00a651 0%, #008c45 100%); color: white; padding: 15px 30px; border: none; border-radius: 10px; cursor: pointer; margin: 10px; transition: transform 0.3s; }
        button:hover { transform: scale(1.05); }
        @media (max-width: 768px) { .container { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <header>
        <h1>Your Dashboard</h1>
        <button onclick="window.location.href='logout.php'">Logout</button>
    </header>
    <div class="container">
        <div class="card">
            <h2>Wallet Balance</h2>
            <p>$<?php echo number_format($balance, 2); ?></p>
        </div>
        <div class="card">
            <h2>Actions</h2>
            <button onclick="window.location.href='deposit.php'">Deposit</button>
            <button onclick="window.location.href='withdraw.php'">Withdraw</button>
            <button onclick="window.location.href='transfer.php'">Transfer</button>
            <button onclick="window.location.href='billpayment.php'">Pay Bills</button>
            <button onclick="window.location.href='history.php'">History</button>
            <button onclick="window.location.href='settings.php'">Settings</button>
        </div>
    </div>
    <script>
        // JS for dashboard
    </script>
</body>
</html>
File: deposit.php
php<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    echo '<script>window.location.href="login.php"</script>';
    exit;
}
$host = 'localhost';
$port = '5432';
$dbname = 'db2k5eo7bmppwp';
$user = 'uaosgoziu56jm';
$pass = 'i0yvztqo0dbe';
$conn = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $pass);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = $_POST['amount'];
    $pin = $_POST['pin'];
    // Verify PIN
    $sql = "SELECT pin FROM users WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $hashed_pin = $stmt->fetchColumn();
    if (password_verify($pin, $hashed_pin)) {
        // Fraud check: simple positive amount
        if ($amount > 0) {
            $sql = "UPDATE users SET balance = balance + :amount WHERE id = :id";
            $stmt = $conn->prepare($sql);
            $stmt->execute(['amount' => $amount, 'id' => $_SESSION['user_id']]);
            // Log
            $log_sql = "INSERT INTO transactions (user_id, type, amount, description) VALUES (:user_id, 'deposit', :amount, 'Wallet deposit')";
            $conn->prepare($log_sql)->execute(['user_id' => $_SESSION['user_id'], 'amount' => $amount]);
            echo '<script>window.location.href="dashboard.php"</script>';
        } else {
            $error = 'Invalid amount';
        }
    } else {
        $error = 'Invalid PIN';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>EasyPay - Deposit</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; margin: 0; padding: 0; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); }
        .container { max-width: 500px; margin: 100px auto; padding: 40px; background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #00a651; }
        form { display: flex; flex-direction: column; gap: 20px; }
        input { padding: 15px; border: 1px solid #ddd; border-radius: 10px; }
        button { background: linear-gradient(90deg, #00a651 0%, #008c45 100%); color: white; padding: 15px; border: none; border-radius: 10px; cursor: pointer; transition: transform 0.3s; }
        button:hover { transform: scale(1.02); }
        .error { color: red; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Deposit to Wallet</h2>
        <?php if ($error) echo "<p class='error'>$error</p>"; ?>
        <form method="POST">
            <input type="number" name="amount" placeholder="Amount" required min="1" step="0.01">
            <input type="password" name="pin" placeholder="PIN" required>
            <button type="submit">Deposit</button>
        </form>
    </div>
    <script>
        // JS if needed
    </script>
</body>
</html>
File: withdraw.php
php<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    echo '<script>window.location.href="login.php"</script>';
    exit;
}
$host = 'localhost';
$port = '5432';
$dbname = 'db2k5eo7bmppwp';
$user = 'uaosgoziu56jm';
$pass = 'i0yvztqo0dbe';
$conn = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $pass);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $amount = $_POST['amount'];
    $pin = $_POST['pin'];
    $sql = "SELECT pin, balance FROM users WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    if (password_verify($pin, $data['pin'])) {
        if ($amount > 0 && $amount <= $data['balance']) {
            $sql = "UPDATE users SET balance = balance - :amount WHERE id = :id";
            $stmt = $conn->prepare($sql);
            $stmt->execute(['amount' => $amount, 'id' => $_SESSION['user_id']]);
            $log_sql = "INSERT INTO transactions (user_id, type, amount, description) VALUES (:user_id, 'withdraw', :amount, 'Wallet withdraw')";
            $conn->prepare($log_sql)->execute(['user_id' => $_SESSION['user_id'], 'amount' => $amount]);
            echo '<script>window.location.href="dashboard.php"</script>';
        } else {
            $error = 'Invalid amount or insufficient balance';
        }
    } else {
        $error = 'Invalid PIN';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>EasyPay - Withdraw</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; margin: 0; padding: 0; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); }
        .container { max-width: 500px; margin: 100px auto; padding: 40px; background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #00a651; }
        form { display: flex; flex-direction: column; gap: 20px; }
        input { padding: 15px; border: 1px solid #ddd; border-radius: 10px; }
        button { background: linear-gradient(90deg, #00a651 0%, #008c45 100%); color: white; padding: 15px; border: none; border-radius: 10px; cursor: pointer; transition: transform 0.3s; }
        button:hover { transform: scale(1.02); }
        .error { color: red; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Withdraw from Wallet</h2>
        <?php if ($error) echo "<p class='error'>$error</p>"; ?>
        <form method="POST">
            <input type="number" name="amount" placeholder="Amount" required min="1" step="0.01">
            <input type="password" name="pin" placeholder="PIN" required>
            <button type="submit">Withdraw</button>
        </form>
    </div>
    <script>
        // JS if needed
    </script>
</body>
</html>
File: transfer.php
php<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    echo '<script>window.location.href="login.php"</script>';
    exit;
}
$host = 'localhost';
$port = '5432';
$dbname = 'db2k5eo7bmppwp';
$user = 'uaosgoziu56jm';
$pass = 'i0yvztqo0dbe';
$conn = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $pass);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $to = $_POST['to'];
    $amount = $_POST['amount'];
    $pin = $_POST['pin'];
    $schedule = isset($_POST['schedule']) ? $_POST['schedule'] : null;
    $sql = "SELECT pin, balance FROM users WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    if (password_verify($pin, $data['pin'])) {
        if ($amount > 0 && $amount <= $data['balance']) {
            $rec_sql = "SELECT id FROM users WHERE phone = :to OR username = :to";
            $rec_stmt = $conn->prepare($rec_sql);
            $rec_stmt->execute(['to' => $to]);
            $receiver = $rec_stmt->fetch(PDO::FETCH_ASSOC);
            if ($receiver) {
                if ($schedule) {
                    // Schedule
                    $log_sql = "INSERT INTO scheduled_transactions (user_id, type, amount, to_from, description, scheduled_date) VALUES (:user_id, 'transfer', :amount, :to_from, 'Scheduled transfer', :scheduled_date)";
                    $conn->prepare($log_sql)->execute(['user_id' => $_SESSION['user_id'], 'amount' => $amount, 'to_from' => $to, 'scheduled_date' => $schedule]);
                } else {
                    // Instant
                    $conn->prepare("UPDATE users SET balance = balance - :amount WHERE id = :id")->execute(['amount' => $amount, 'id' => $_SESSION['user_id']]);
                    $conn->prepare("UPDATE users SET balance = balance + :amount WHERE id = :id")->execute(['amount' => $amount, 'id' => $receiver['id']]);
                    $log_sql = "INSERT INTO transactions (user_id, type, amount, to_from, description) VALUES (:user_id, 'transfer', :amount, :to_from, 'Money transfer')";
                    $conn->prepare($log_sql)->execute(['user_id' => $_SESSION['user_id'], 'amount' => $amount, 'to_from' => $to]);
                }
                echo '<script>window.location.href="dashboard.php"</script>';
            } else {
                $error = 'Receiver not found';
            }
        } else {
            $error = 'Invalid amount or insufficient balance';
        }
    } else {
        $error = 'Invalid PIN';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>EasyPay - Transfer</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; margin: 0; padding: 0; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); }
        .container { max-width: 500px; margin: 100px auto; padding: 40px; background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #00a651; }
        form { display: flex; flex-direction: column; gap: 20px; }
        input { padding: 15px; border: 1px solid #ddd; border-radius: 10px; }
        button { background: linear-gradient(90deg, #00a651 0%, #008c45 100%); color: white; padding: 15px; border: none; border-radius: 10px; cursor: pointer; transition: transform 0.3s; }
        button:hover { transform: scale(1.02); }
        .error { color: red; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Money Transfer</h2>
        <?php if ($error) echo "<p class='error'>$error</p>"; ?>
        <form method="POST">
            <input type="text" name="to" placeholder="Phone or Username" required>
            <input type="number" name="amount" placeholder="Amount" required min="1" step="0.01">
            <input type="password" name="pin" placeholder="PIN" required>
            <input type="datetime-local" name="schedule" placeholder="Schedule (optional)">
            <button type="submit">Transfer</button>
        </form>
    </div>
    <script>
        // JS if needed
    </script>
</body>
</html>
File: billpayment.php
php<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    echo '<script>window.location.href="login.php"</script>';
    exit;
}
$providers = ['Electricity', 'Gas', 'Water', 'Jazz Recharge', 'Telenor Recharge', 'Netflix Subscription'];
$host = 'localhost';
$port = '5432';
$dbname = 'db2k5eo7bmppwp';
$user = 'uaosgoziu56jm';
$pass = 'i0yvztqo0dbe';
$conn = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $pass);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $provider = $_POST['provider'];
    $amount = $_POST['amount'];
    $pin = $_POST['pin'];
    $sql = "SELECT pin, balance FROM users WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    if (password_verify($pin, $data['pin'])) {
        if ($amount > 0 && $amount <= $data['balance']) {
            $sql = "UPDATE users SET balance = balance - :amount WHERE id = :id";
            $stmt = $conn->prepare($sql);
            $stmt->execute(['amount' => $amount, 'id' => $_SESSION['user_id']]);
            $log_sql = "INSERT INTO transactions (user_id, type, amount, to_from, description) VALUES (:user_id, 'bill', :amount, :to_from, 'Bill payment')";
            $conn->prepare($log_sql)->execute(['user_id' => $_SESSION['user_id'], 'amount' => $amount, 'to_from' => $provider]);
            echo '<script>window.location.href="dashboard.php"</script>';
        } else {
            $error = 'Invalid amount or insufficient balance';
        }
    } else {
        $error = 'Invalid PIN';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>EasyPay - Bill Payment</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; margin: 0; padding: 0; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); }
        .container { max-width: 500px; margin: 100px auto; padding: 40px; background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #00a651; }
        form { display: flex; flex-direction: column; gap: 20px; }
        select, input { padding: 15px; border: 1px solid #ddd; border-radius: 10px; }
        button { background: linear-gradient(90deg, #00a651 0%, #008c45 100%); color: white; padding: 15px; border: none; border-radius: 10px; cursor: pointer; transition: transform 0.3s; }
        button:hover { transform: scale(1.02); }
        .error { color: red; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Bill Payment</h2>
        <?php if ($error) echo "<p class='error'>$error</p>"; ?>
        <form method="POST">
            <select name="provider" required>
                <option value="">Select Provider</option>
                <?php foreach ($providers as $prov) echo "<option value='$prov'>$prov</option>"; ?>
            </select>
            <input type="number" name="amount" placeholder="Amount" required min="1" step="0.01">
            <input type="password" name="pin" placeholder="PIN" required>
            <button type="submit">Pay</button>
        </form>
    </div>
    <script>
        // JS if needed
    </script>
</body>
</html>
File: history.php
php<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    echo '<script>window.location.href="login.php"</script>';
    exit;
}
$host = 'localhost';
$port = '5432';
$dbname = 'db2k5eo7bmppwp';
$user = 'uaosgoziu56jm';
$pass = 'i0yvztqo0dbe';
$conn = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $pass);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$sql = "SELECT * FROM transactions WHERE user_id = :user_id ORDER BY date DESC";
$stmt = $conn->prepare($sql);
$stmt->execute(['user_id' => $_SESSION['user_id']]);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
// For report, if download
if (isset($_GET['download'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="transaction_history.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Type', 'Amount', 'To/From', 'Description', 'Date', 'Status']);
    foreach ($transactions as $trans) {
        fputcsv($output, [$trans['id'], $trans['type'], $trans['amount'], $trans['to_from'], $trans['description'], $trans['date'], $trans['status']]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>EasyPay - Transaction History</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; margin: 0; padding: 0; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); }
        .container { max-width: 1000px; margin: 50px auto; padding: 20px; background: white; border-radius: 15px; box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #00a651; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #00a651; color: white; }
        tr:hover { background: #f9f9f9; }
        button { background: linear-gradient(90deg, #00a651 0%, #008c45 100%); color: white; padding: 10px 20px; border: none; border-radius: 10px; cursor: pointer; margin: 20px auto; display: block; transition: transform 0.3s; }
        button:hover { transform: scale(1.05); }
        @media (max-width: 768px) { table { font-size: 0.8em; } }
    </style>
</head>
<body>
    <div class="container">
        <h2>Transaction History</h2>
        <table>
            <tr><th>Type</th><th>Amount</th><th>To/From</th><th>Description</th><th>Date</th><th>Status</th></tr>
            <?php foreach ($transactions as $trans): ?>
            <tr>
                <td><?php echo htmlspecialchars($trans['type']); ?></td>
                <td><?php echo number_format($trans['amount'], 2); ?></td>
                <td><?php echo htmlspecialchars($trans['to_from'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($trans['description'] ?? 'N/A'); ?></td>
                <td><?php echo $trans['date']; ?></td>
                <td><?php echo htmlspecialchars($trans['status']); ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <button onclick="window.location.href='history.php?download=1'">Download Report (CSV)</button>
    </div>
    <script>
        // JS if needed
    </script>
</body>
</html>
File: settings.php
php<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    echo '<script>window.location.href="login.php"</script>';
    exit;
}
$host = 'localhost';
$port = '5432';
$dbname = 'db2k5eo7bmppwp';
$user = 'uaosgoziu56jm';
$pass = 'i0yvztqo0dbe';
$conn = new PDO("pgsql:host=$host;port=$port;dbname=$dbname", $user, $pass);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $new_pin = password_hash($_POST['new_pin'], PASSWORD_DEFAULT);
    $sql = "UPDATE users SET pin = :pin WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute(['pin' => $new_pin, 'id' => $_SESSION['user_id']]);
    $success = 'PIN updated successfully';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>EasyPay - Settings</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; margin: 0; padding: 0; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); }
        .container { max-width: 500px; margin: 100px auto; padding: 40px; background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #00a651; }
        form { display: flex; flex-direction: column; gap: 20px; }
        input { padding: 15px; border: 1px solid #ddd; border-radius: 10px; }
        button { background: linear-gradient(90deg, #00a651 0%, #008c45 100%); color: white; padding: 15px; border: none; border-radius: 10px; cursor: pointer; transition: transform 0.3s; }
        button:hover { transform: scale(1.02); }
        .success { color: green; text-align: center; }
        .error { color: red; text-align: center; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Account Settings</h2>
        <?php if ($success) echo "<p class='success'>$success</p>"; ?>
        <?php if ($error) echo "<p class='error'>$error</p>"; ?>
        <form method="POST">
            <input type="password" name="new_pin" placeholder="New PIN" required>
            <button type="submit">Update PIN</button>
        </form>
        <!-- Add more settings like email update if needed -->
    </div>
    <script>
        // JS if needed
    </script>
</body>
</html>
File: logout.php
php<?php
session_start();
session_destroy();
echo '<script>window.location.href="index.php"</script>';
?>
