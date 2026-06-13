<?php
session_start();

// ---------- Helper: factorial function ----------
function fact($x) {
    if (!is_numeric($x)) {
        throw new Exception("Factorial requires a numeric argument");
    }
    $x = (int)$x;
    if ($x < 0) {
        throw new Exception("Factorial of negative number is undefined");
    }
    if ($x == 0 || $x == 1) return 1;
    $r = 1;
    for ($i = 2; $i <= $x; $i++) {
        $r *= $i;
    }
    return $r;
}

// ---------- Evaluate expression safely ----------
function evaluateExpression($expr) {
    // Remove whitespace
    $expr = trim($expr);
    if ($expr === '') return ['error' => 'Empty expression'];

    // Replace ^ with ** (PHP exponentiation)
    $expr = str_replace('^', '**', $expr);

    // Replace constants (word boundaries)
    $expr = preg_replace('/\bpi\b/i', 'M_PI', $expr);
    $expr = preg_replace('/\be\b/i', 'M_E', $expr);

    // Replace function names (case‑insensitive)
    $functions = [
        'sin'   => 'sin',
        'cos'   => 'cos',
        'tan'   => 'tan',
        'asin'  => 'asin',
        'acos'  => 'acos',
        'atan'  => 'atan',
        'log'   => 'log10',   // log base 10
        'ln'    => 'log',     // natural log
        'sqrt'  => 'sqrt',
        'abs'   => 'abs',
        'exp'   => 'exp',
        'fact'  => 'fact',    // custom factorial
    ];
    foreach ($functions as $name => $phpFunc) {
        $expr = preg_replace('/\b' . preg_quote($name, '/') . '\b/i', $phpFunc, $expr);
    }

    // After replacement, no letters should remain (only allowed tokens)
    if (preg_match('/[a-z]/i', $expr)) {
        return ['error' => 'Invalid characters or unknown function'];
    }

    // Check for balanced parentheses (simple check)
    if (substr_count($expr, '(') !== substr_count($expr, ')')) {
        return ['error' => 'Unbalanced parentheses'];
    }

    // Secure evaluation – only arithmetic remains
    try {
        // Evaluate with all allowed math functions in scope
        $result = eval("return ($expr);");
        if (!is_numeric($result) && !is_float($result) && !is_int($result)) {
            return ['error' => 'Expression did not return a number'];
        }
        return ['result' => $result];
    } catch (Throwable $e) {
        return ['error' => 'Calculation error: ' . $e->getMessage()];
    }
}

// ---------- Format number for display ----------
function formatNumber($num) {
    if (!is_numeric($num)) return '0';
    if (floor($num) == $num && is_finite($num)) {
        return number_format($num, 0, '.', '');
    }
    $formatted = rtrim(rtrim(number_format($num, 10, '.', ''), '0'), '.');
    if (abs($num) < 0.0000000001 && $num != 0) {
        return sprintf('%.10e', $num);
    }
    if (abs($num) > 999999999999999) {
        return sprintf('%.10e', $num);
    }
    return $formatted;
}

// ---------- History management ----------
if (!isset($_SESSION['calc_history'])) {
    $_SESSION['calc_history'] = [];
}

$expression = '';
$resultDisplay = '';
$resultClass = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['clear_history'])) {
        $_SESSION['calc_history'] = [];
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    if (isset($_POST['calculate'])) {
        $expression = $_POST['expression'] ?? '';
        $evalResult = evaluateExpression($expression);

        if (isset($evalResult['error'])) {
            $resultDisplay = $evalResult['error'];
            $resultClass = 'error';
        } else {
            $num = $evalResult['result'];
            $formatted = formatNumber($num);
            $resultDisplay = $formatted;
            $resultClass = 'success';

            // Store in history (newest first)
            array_unshift($_SESSION['calc_history'], [
                'expression' => $expression,
                'result'     => $formatted,
                'time'       => time()
            ]);
            if (count($_SESSION['calc_history']) > 10) {
                array_pop($_SESSION['calc_history']);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scientific Calculator – PHP</title>
    <style>
        :root {
            --bg: #1a1a2e;
            --card: #16213e;
            --accent: #e94560;
            --accent-hover: #ff6b81;
            --btn-bg: #0f3460;
            --btn-hover: #1a4a7a;
            --display-bg: #0d1b2a;
            --text: #eee;
            --text-secondary: #aaa;
            --radius: 12px;
            --shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            background: var(--bg);
            font-family: 'Segoe UI', system-ui, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            color: var(--text);
        }
        .calculator {
            width: 100%;
            max-width: 480px;
            background: var(--card);
            border-radius: var(--radius);
            padding: 24px 20px;
            box-shadow: var(--shadow);
            border: 1px solid #2a2a4a;
        }
        h2 {
            text-align: center;
            font-weight: 600;
            letter-spacing: -0.3px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        h2 span { font-size: 1.8rem; }
        .display {
            background: var(--display-bg);
            border-radius: var(--radius);
            padding: 16px 18px;
            margin-bottom: 18px;
            border: 1px solid #2a2a4a;
            min-height: 80px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .display input {
            width: 100%;
            background: transparent;
            border: none;
            outline: none;
            font-size: 1.4rem;
            font-family: 'Fira Code', monospace;
            color: #fff;
            text-align: right;
            padding: 0;
            pointer-events: none;
        }
        .result-preview {
            text-align: right;
            font-size: 1.8rem;
            font-weight: 700;
            font-family: 'Fira Code', monospace;
            margin-top: 8px;
            color: #4ecdc4;
            min-height: 30px;
        }
        .result-preview.error {
            color: #ff6b6b;
            font-size: 1rem;
        }
        .button-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 10px;
        }
        .btn {
            padding: 14px 5px;
            font-size: 1rem;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: 0.15s ease;
            background: var(--btn-bg);
            color: #fff;
            text-align: center;
            box-shadow: 0 2px 6px rgba(0,0,0,0.25);
            font-family: inherit;
        }
        .btn:hover {
            background: var(--btn-hover);
            transform: translateY(-1px);
        }
        .btn:active {
            transform: scale(0.96);
            box-shadow: 0 1px 3px rgba(0,0,0,0.3);
        }
        .btn.operator { background: #2d4059; }
        .btn.func    { background: #4a3f6b; font-size: 0.85rem; }
        .btn.const   { background: #3f5a6b; }
        .btn.equals  {
            background: var(--accent);
            color: #fff;
            font-size: 1.3rem;
            font-weight: 700;
        }
        .btn.equals:hover { background: var(--accent-hover); }
        .btn.clear   { background: #3a3a5c; }
        .btn.backspace { background: #3a3a5c; }
        .btn.wide {
            grid-column: span 2;
        }
        .history-section {
            margin-top: 24px;
            border-top: 1px solid #2a2a4a;
            padding-top: 16px;
        }
        .history-section h3 {
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: var(--text-secondary);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .history-list {
            list-style: none;
            max-height: 160px;
            overflow-y: auto;
            padding-right: 5px;
        }
        .history-list::-webkit-scrollbar { width: 5px; }
        .history-list::-webkit-scrollbar-thumb { background: #2a2a4a; border-radius: 10px; }
        .history-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--display-bg);
            padding: 8px 12px;
            border-radius: 6px;
            font-family: 'Fira Code', monospace;
            font-size: 0.85rem;
            margin-bottom: 6px;
        }
        .history-expr { color: var(--text-secondary); }
        .history-result { color: #4ecdc4; font-weight: 600; }
        .btn-clear-history {
            background: transparent;
            border: 1px solid #2a2a4a;
            color: var(--text-secondary);
            padding: 8px 16px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.8rem;
            margin-top: 8px;
            width: 100%;
            text-transform: uppercase;
        }
        .btn-clear-history:hover { border-color: var(--accent); color: var(--accent); }
        .no-history { color: #666; font-style: italic; font-size: 0.85rem; text-align: center; }
        @media (max-width: 450px) {
            .btn { padding: 12px 3px; font-size: 0.9rem; }
            .btn.func { font-size: 0.75rem; }
        }
    </style>
</head>
<body>
<div class="calculator">
    <h2><span>🧪</span> Scientific Calculator <span>🔬</span></h2>
    <form method="POST" id="calcForm">
        <div class="display">
            <input type="text" name="expression" id="expression" readonly
                   value="<?php echo htmlspecialchars($expression); ?>"
                   placeholder="Enter expression...">
            <div class="result-preview <?php echo $resultClass; ?>">
                <?php echo htmlspecialchars($resultDisplay); ?>
            </div>
        </div>

        <!-- Button grid -->
        <div class="button-grid">
            <!-- Row 1 -->
            <button type="button" class="btn func" onclick="append('sin(')">sin</button>
            <button type="button" class="btn func" onclick="append('cos(')">cos</button>
            <button type="button" class="btn func" onclick="append('tan(')">tan</button>
            <button type="button" class="btn func" onclick="append('log(')">log</button>
            <button type="button" class="btn func" onclick="append('ln(')">ln</button>

            <!-- Row 2 -->
            <button type="button" class="btn func" onclick="append('asin(')">sin⁻¹</button>
            <button type="button" class="btn func" onclick="append('acos(')">cos⁻¹</button>
            <button type="button" class="btn func" onclick="append('atan(')">tan⁻¹</button>
            <button type="button" class="btn func" onclick="append('sqrt(')">√</button>
            <button type="button" class="btn func" onclick="append('fact(')">x!</button>

            <!-- Row 3 -->
            <button type="button" class="btn func" onclick="append('exp(')">exp</button>
            <button type="button" class="btn func" onclick="append('abs(')">abs</button>
            <button type="button" class="btn const" onclick="append('pi')">π</button>
            <button type="button" class="btn const" onclick="append('e')">e</button>
            <button type="button" class="btn operator" onclick="append('^')">xʸ</button>

            <!-- Row 4 -->
            <button type="button" class="btn" onclick="append('7')">7</button>
            <button type="button" class="btn" onclick="append('8')">8</button>
            <button type="button" class="btn" onclick="append('9')">9</button>
            <button type="button" class="btn operator" onclick="append('/')">÷</button>
            <button type="button" class="btn clear" onclick="clearEntry()">C</button>

            <!-- Row 5 -->
            <button type="button" class="btn" onclick="append('4')">4</button>
            <button type="button" class="btn" onclick="append('5')">5</button>
            <button type="button" class="btn" onclick="append('6')">6</button>
            <button type="button" class="btn operator" onclick="append('*')">×</button>
            <button type="button" class="btn clear" onclick="clearAll()">AC</button>

            <!-- Row 6 -->
            <button type="button" class="btn" onclick="append('1')">1</button>
            <button type="button" class="btn" onclick="append('2')">2</button>
            <button type="button" class="btn" onclick="append('3')">3</button>
            <button type="button" class="btn operator" onclick="append('-')">−</button>
            <button type="button" class="btn backspace" onclick="backspace()">⌫</button>

            <!-- Row 7 -->
            <button type="button" class="btn" onclick="append('0')">0</button>
            <button type="button" class="btn" onclick="append('.')">.</button>
            <button type="button" class="btn" onclick="append('(')">(</button>
            <button type="button" class="btn" onclick="append(')')">)</button>
            <button type="button" class="btn operator" onclick="append('+')">+</button>

            <!-- Row 8 -->
            <button type="button" class="btn operator" onclick="append('%')">%</button>
            <button type="submit" name="calculate" class="btn equals wide">=</button>
        </div>
    </form>

    <!-- History -->
    <div class="history-section">
        <h3>📜 History <span style="background:rgba(233,68,96,0.15); padding:2px 10px; border-radius:20px; font-size:0.7rem;"><?php echo count($_SESSION['calc_history']); ?></span></h3>
        <?php if (!empty($_SESSION['calc_history'])): ?>
            <ul class="history-list">
                <?php foreach ($_SESSION['calc_history'] as $item): ?>
                    <li class="history-item">
                        <span class="history-expr"><?php echo htmlspecialchars($item['expression']); ?></span>
                        <span class="history-result">= <?php echo htmlspecialchars($item['result']); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <form method="POST" style="margin-top:6px;">
                <button type="submit" name="clear_history" class="btn-clear-history">🗑️ Clear History</button>
            </form>
        <?php else: ?>
            <p class="no-history">No calculations yet. Start typing!</p>
        <?php endif; ?>
    </div>
</div>

<script>
    const input = document.getElementById('expression');

    function append(char) {
        input.value += char;
        input.focus();
    }

    function clearEntry() {
        input.value = '';
    }

    function clearAll() {
        input.value = '';
        document.querySelector('.result-preview').textContent = '';
    }

    function backspace() {
        input.value = input.value.slice(0, -1);
    }

    // Prevent form submission if expression is empty
    document.getElementById('calcForm').addEventListener('submit', function(e) {
        if (input.value.trim() === '') {
            e.preventDefault();
            alert('Please enter an expression.');
        }
    });
</script>
</body>
</html>
