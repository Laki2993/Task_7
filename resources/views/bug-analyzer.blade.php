<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bug Analyzer - AI анализатор ошибок</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            margin-bottom: 20px;
        }
        
        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }
        
        .subtitle {
            color: #666;
            margin-bottom: 25px;
            font-size: 14px;
        }
        
        .upload-area {
            border: 2px dashed #ccc;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .upload-area:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        
        input[type="file"] {
            display: none;
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 25px;
            font-size: 16px;
            cursor: pointer;
            margin-top: 15px;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: scale(1.02);
        }
        
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .error {
            background: #fee;
            color: #c00;
            padding: 15px;
            border-radius: 10px;
            margin-top: 15px;
        }
        
        .result {
            margin-top: 20px;
            animation: fadeIn 0.5s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .result h2 {
            color: #333;
            margin-bottom: 15px;
            font-size: 20px;
        }
        
        .preview {
            max-width: 100%;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .info-row {
            padding: 12px;
            background: #f5f5f5;
            border-radius: 10px;
            margin-bottom: 10px;
        }
        
        .info-label {
            font-weight: bold;
            color: #555;
            margin-bottom: 5px;
        }
        
        .info-value {
            color: #333;
            word-break: break-word;
        }
        
        .severity-Critical { background: #fee; color: #c00; }
        .severity-High { background: #ffe0b3; color: #cc7000; }
        .severity-Medium { background: #fff3cd; color: #856404; }
        .severity-Low { background: #d4edda; color: #155724; }
        
        pre {
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 15px;
            border-radius: 10px;
            overflow-x: auto;
            font-size: 14px;
        }
        
        .loading {
            text-align: center;
            padding: 20px;
        }
        
        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>Bug Analyzer</h1>
            <p class="subtitle">Загрузи скриншот ошибки — ИИ проанализирует и предложит решение</p>
            
            @if(session('error'))
                <div class="error">{{ session('error') }}</div>
            @endif
            
            <form method="POST" enctype="multipart/form-data" id="uploadForm">
                @csrf
                <div class="upload-area" onclick="document.getElementById('fileInput').click()">
                    <p>Нажми или перетащи скриншот сюда</p>
                    <p style="font-size: 12px; color: #888; margin-top: 10px;">PNG, JPG, JPEG (макс. 5MB)</p>
                </div>
                <input type="file" name="screenshot" id="fileInput" accept="image/*" required>
                <button type="submit" class="btn" id="submitBtn">🔬 Анализировать</button>
            </form>
        </div>
        
        @if(isset($result) && isset($result['error_type']))
            <div class="card result">
                <h2>Результат анализа</h2>
                
                @if(isset($image))
                    <img src="data:{{ $mime }};base64,{{ $image }}" class="preview" alt="Screenshot">
                @endif
                
                <div class="info-row">
                    <div class="info-label">Тип ошибки</div>
                    <div class="info-value">{{ $result['error_type'] ?? 'Не определен' }}</div>
                </div>
                
                <div class="info-row">
                    <div class="info-label">Описание</div>
                    <div class="info-value">{{ $result['description'] ?? '—' }}</div>
                </div>
                
                <div class="info-row">
                    <div class="info-label">Решение</div>
                    <div class="info-value">
                        <pre>{{ $result['solution'] ?? '—' }}</pre>
                    </div>
                </div>
                
                <div class="info-row">
                    <div class="info-label">Серьёзность</div>
                    <div class="info-value severity-{{ $result['severity'] ?? '' }}">
                        {{ $result['severity'] ?? '—' }}
                    </div>
                </div>
            </div>
        @endif
    </div>
    
    <script>
        document.getElementById('uploadForm').addEventListener('submit', function() {
            document.getElementById('submitBtn').disabled = true;
            document.getElementById('submitBtn').textContent = '⏳ Анализируем...';
        });
        
        document.getElementById('fileInput').addEventListener('change', function(e) {
            const fileName = e.target.files[0]?.name;
            if (fileName) {
                document.querySelector('.upload-area p:first-child').innerHTML = '' + fileName;
            }
        });
    </script>
</body>
</html>