  
<?php
session_start();

// Processar ações via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'calcular_meta':
            $peso = floatval($_POST['peso'] ?? 0);
            $altura = floatval($_POST['altura'] ?? 0);
            
            if ($peso >= 30 && $peso <= 300 && $altura >= 100 && $altura <= 250) {
                $_SESSION['meta'] = round($peso * 35);
                $_SESSION['consumido'] = 0;
                $_SESSION['registros'] = [];
                $_SESSION['data'] = date('Y-m-d');
            }
            break;
            
        case 'registrar':
            $quantidade = intval($_POST['quantidade'] ?? 0);
            
            if ($quantidade > 0 && $quantidade <= 5000) {
                $_SESSION['consumido'] = ($_SESSION['consumido'] ?? 0) + $quantidade;
                
                if (!isset($_SESSION['registros'])) {
                    $_SESSION['registros'] = [];
                }
                
                $_SESSION['registros'][] = [
                    'id' => time() . rand(1000, 9999),
                    'quantidade' => $quantidade,
                    'hora' => date('H:i')
                ];
            }
            break;
            
        case 'excluir':
            $id = $_POST['id'] ?? '';
            
            if (isset($_SESSION['registros'])) {
                foreach ($_SESSION['registros'] as $key => $reg) {
                    if ($reg['id'] == $id) {
                        $_SESSION['consumido'] -= $reg['quantidade'];
                        unset($_SESSION['registros'][$key]);
                        $_SESSION['registros'] = array_values($_SESSION['registros']);
                        break;
                    }
                }
            }
            break;
            
        case 'reiniciar':
            session_destroy();
            session_start();
            break;
    }
    
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Verificar se mudou o dia
if (isset($_SESSION['data']) && $_SESSION['data'] !== date('Y-m-d')) {
    session_destroy();
    session_start();
}

$meta = $_SESSION['meta'] ?? 0;
$consumido = $_SESSION['consumido'] ?? 0;
$registros = $_SESSION['registros'] ?? [];
$percentual = $meta > 0 ? min(round(($consumido / $meta) * 100), 100) : 0;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AquaPlus - Controle de Hidratação</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 500px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        h1 {
            color: #667eea;
            text-align: center;
            margin-bottom: 30px;
            font-size: 2em;
        }

        .section {
            margin-bottom: 25px;
        }

        label {
            display: block;
            color: #555;
            font-weight: 600;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            transition: border 0.3s;
        }

        input:focus {
            outline: none;
            border-color: #667eea;
        }

        button {
            width: 100%;
            padding: 14px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            margin-top: 10px;
        }

        button:hover {
            background: #5568d3;
        }

        .progress-container {
            margin: 25px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 15px;
        }

        .progress-bar {
            width: 100%;
            height: 30px;
            background: #e0e0e0;
            border-radius: 15px;
            overflow: hidden;
            margin: 15px 0;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea, #764ba2);
            transition: width 0.5s;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            width: <?php echo $percentual; ?>%;
        }

        .meta-info {
            text-align: center;
            color: #555;
            font-size: 18px;
            margin: 10px 0;
        }

        .celebracao {
            text-align: center;
            font-size: 50px;
            animation: bounce 0.5s;
            margin-top: 15px;
        }

        @keyframes bounce {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.2); }
        }

        .historico {
            max-height: 300px;
            overflow-y: auto;
        }

        .registro {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            background: #f8f9fa;
            border-radius: 10px;
            margin-bottom: 10px;
        }

        .registro button {
            width: auto;
            padding: 8px 16px;
            background: #dc3545;
            margin-top: 0;
        }

        .registro button:hover {
            background: #c82333;
        }

        .input-group {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .btn-secondary {
            background: #6c757d;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>💧 AquaPlus</h1>

        <?php if ($meta == 0): ?>
        <!-- Configuração Inicial -->
        <form method="POST" class="section">
            <input type="hidden" name="action" value="calcular_meta">
            <div class="input-group">
                <div>
                    <label for="peso">Peso (kg)</label>
                    <input type="number" id="peso" name="peso" placeholder="Ex: 70" min="30" max="300" required>
                </div>
                <div>
                    <label for="altura">Altura (cm)</label>
                    <input type="number" id="altura" name="altura" placeholder="Ex: 170" min="100" max="250" required>
                </div>
            </div>
            <button type="submit">Calcular Meta</button>
        </form>

        <?php else: ?>
        <!-- Progresso -->
        <div class="progress-container">
            <div class="meta-info">
                Meta diária: <strong><?php echo $meta; ?></strong>ml
            </div>
            <div class="progress-bar">
                <div class="progress-fill">
                    <?php echo $percentual; ?>%
                </div>
            </div>
            <div class="meta-info">
                Consumido: <strong><?php echo $consumido; ?></strong>ml de <strong><?php echo $meta; ?></strong>ml
            </div>
            <?php if ($percentual >= 100): ?>
            <div class="celebracao">🎉 Meta atingida!</div>
            <?php endif; ?>
        </div>

        <!-- Registrar Consumo -->
        <form method="POST" class="section">
            <input type="hidden" name="action" value="registrar">
            <label for="quantidade">Adicionar água (ml)</label>
            <input type="number" id="quantidade" name="quantidade" placeholder="Ex: 250" min="1" max="5000" required>
            <button type="submit">Registrar</button>
        </form>

        <!-- Histórico -->
        <div class="section">
            <h3 style="color: #555; margin-bottom: 15px;">📋 Histórico de Hoje</h3>
            <div class="historico">
                <?php if (empty($registros)): ?>
                <p style="text-align: center; color: #999;">Nenhum registro ainda</p>
                <?php else: ?>
                    <?php foreach (array_reverse($registros) as $reg): ?>
                    <div class="registro">
                        <span><?php echo $reg['hora']; ?> - <?php echo $reg['quantidade']; ?>ml</span>
                        <form method="POST" style="margin: 0;">
                            <input type="hidden" name="action" value="excluir">
                            <input type="hidden" name="id" value="<?php echo $reg['id']; ?>">
                            <button type="submit">Excluir</button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <form method="POST">
            <input type="hidden" name="action" value="reiniciar">
            <button type="submit" class="btn-secondary">Nova Configuração</button>
        </form>
        <?php endif; ?>
    </div>
</body>
</html>