<?php
/**
 * Upload Handler - Mundial 2026 Admin
 * Sistema centralizado para upload de arquivos
 */

require_once __DIR__ . '/auth.php';

// Verificar autenticação
if (!isAdminAuthenticated()) {
    authFlowLog('admin_upload_auth_failed', [
        'session_keys' => array_keys($_SESSION)
    ]);
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Acesso não autorizado']);
    exit;
}

// Configurações de upload
$config = [
    'max_file_size' => 5 * 1024 * 1024, // 5MB
    'allowed_types' => [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp'
    ],
    'upload_path' => __DIR__ . '/../uploads/',
    'base_url' => '../uploads/'
];

// Obter tipo de upload
$type = $_GET['type'] ?? 'general';
$folder = getUploadFolder($type);

// Processar upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    header('Content-Type: application/json');
    
    try {
        $result = handleFileUpload($_FILES['file'], $config, $folder);
        echo json_encode($result);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

/**
 * Funções de processamento
 */
function handleFileUpload($file, $config, $folder) {
    // Validar upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception(getUploadErrorMessage($file['error']));
    }
    
    // Validar tamanho
    if ($file['size'] > $config['max_file_size']) {
        throw new Exception('O arquivo é muito grande. Tamanho máximo: ' . formatBytes($config['max_file_size']));
    }
    
    // Validar tipo MIME
    $mimeType = mime_content_type($file['tmp_name']);
    if (!array_key_exists($mimeType, $config['allowed_types'])) {
        throw new Exception('Tipo de arquivo não permitido. Tipos permitidos: ' . implode(', ', array_values($config['allowed_types'])));
    }
    
    // Validar dimensões se for imagem
    if (strpos($mimeType, 'image/') === 0) {
        validateImageDimensions($file['tmp_name'], $type);
    }
    
    // Gerar nome único
    $extension = $config['allowed_types'][$mimeType];
    $fileName = generateUniqueFileName($folder, $extension);
    $relativePath = $folder . '/' . $fileName;
    $fullPath = $config['upload_path'] . $relativePath;
    
    // Criar diretório se não existir
    $dir = dirname($fullPath);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    
    // Mover arquivo
    if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
        throw new Exception('Erro ao salvar o arquivo');
    }
    
    // Otimizar imagem se necessário
    if (strpos($mimeType, 'image/') === 0) {
        optimizeImage($fullPath, $mimeType);
    }
    
    // Gerar thumbnails se necessário
    $thumbnailPath = generateThumbnail($fullPath, $relativePath, $config);
    
    return [
        'success' => true,
        'file' => [
            'name' => $fileName,
            'original_name' => $file['name'],
            'size' => $file['size'],
            'type' => $mimeType,
            'extension' => $extension,
            'path' => $relativePath,
            'url' => $config['base_url'] . $relativePath,
            'thumbnail' => $thumbnailPath ? $config['base_url'] . $thumbnailPath : null,
            'dimensions' => getImageDimensions($fullPath)
        ]
    ];
}

function getUploadFolder($type) {
    $folders = [
        'general' => 'general',
        'teams' => 'teams',
        'players' => 'players',
        'news' => 'news',
        'stadiums' => 'stadiums',
        'ads' => 'ads'
    ];
    
    return $folders[$type] ?? 'general';
}

function generateUniqueFileName($folder, $extension) {
    $prefix = date('Y-m-d_H-i-s');
    $random = uniqid();
    $counter = 1;
    
    $fileName = "{$prefix}_{$random}.{$extension}";
    $fullPath = __DIR__ . "/../uploads/{$folder}/{$fileName}";
    
    // Garantir nome único
    while (file_exists($fullPath)) {
        $fileName = "{$prefix}_{$random}_{$counter}.{$extension}";
        $fullPath = __DIR__ . "/../uploads/{$folder}/{$fileName}";
        $counter++;
    }
    
    return $fileName;
}

function validateImageDimensions($filePath, $type) {
    $imageInfo = getimagesize($filePath);
    if (!$imageInfo) {
        throw new Exception('Arquivo de imagem inválido');
    }
    
    $width = $imageInfo[0];
    $height = $imageInfo[1];
    
    // Validar dimensões mínimas
    if ($width < 100 || $height < 100) {
        throw new Exception('A imagem deve ter no mínimo 100x100 pixels');
    }
    
    // Validar dimensões máximas
    if ($width > 4000 || $height > 4000) {
        throw new Exception('A imagem deve ter no máximo 4000x4000 pixels');
    }
    
    return [$width, $height];
}

function getImageDimensions($filePath) {
    $imageInfo = getimagesize($filePath);
    if (!$imageInfo) {
        return null;
    }
    
    return [
        'width' => $imageInfo[0],
        'height' => $imageInfo[1]
    ];
}

function optimizeImage($filePath, $mimeType) {
    // Apenas para JPEG e PNG
    if (!in_array($mimeType, ['image/jpeg', 'image/png'])) {
        return;
    }
    
    $quality = 85; // Qualidade JPEG
    $compression = 6; // Compressão PNG
    
    try {
        if ($mimeType === 'image/jpeg') {
            $image = imagecreatefromjpeg($filePath);
            if ($image) {
                imagejpeg($image, $filePath, $quality);
                imagedestroy($image);
            }
        } elseif ($mimeType === 'image/png') {
            $image = imagecreatefrompng($filePath);
            if ($image) {
                imagepng($image, $filePath, $compression);
                imagedestroy($image);
            }
        }
    } catch (Exception $e) {
        // Logar erro mas não falhar upload
        error_log('Erro ao otimizar imagem: ' . $e->getMessage());
    }
}

function generateThumbnail($filePath, $relativePath, $config) {
    // Gerar thumbnail apenas para imagens grandes
    $imageInfo = getimagesize($filePath);
    if (!$imageInfo) {
        return null;
    }
    
    $width = $imageInfo[0];
    $height = $imageInfo[1];
    
    // Se imagem já for pequena, não gerar thumbnail
    if ($width <= 300 && $height <= 300) {
        return null;
    }
    
    try {
        // Criar thumbnail de 300x300 (cropado)
        $thumbnailWidth = 300;
        $thumbnailHeight = 300;
        
        // Calcular proporção
        $ratio = max($width / $thumbnailWidth, $height / $thumbnailHeight);
        $scaledWidth = (int)($width / $ratio);
        $scaledHeight = (int)($height / $ratio);
        
        // Criar thumbnail
        $thumbnail = imagecreatetruecolor($thumbnailWidth, $thumbnailHeight);
        $source = null;
        
        $extension = pathinfo($filePath, PATHINFO_EXTENSION);
        
        switch (strtolower($extension)) {
            case 'jpg':
            case 'jpeg':
                $source = imagecreatefromjpeg($filePath);
                break;
            case 'png':
                $source = imagecreatefrompng($filePath);
                break;
            case 'gif':
                $source = imagecreatefromgif($filePath);
                break;
            case 'webp':
                $source = imagecreatefromwebp($filePath);
                break;
        }
        
        if (!$source) {
            return null;
        }
        
        // Redimensionar e cropar
        imagecopyresampled(
            $thumbnail,
            $source,
            0, 0, 0, 0,
            $thumbnailWidth, $thumbnailHeight,
            $scaledWidth, $scaledHeight
        );
        
        // Salvar thumbnail
        $thumbnailPath = str_replace('.', '_thumb.', $relativePath);
        $fullThumbnailPath = $config['upload_path'] . $thumbnailPath;
        
        imagejpeg($thumbnail, $fullThumbnailPath, 85);
        
        imagedestroy($thumbnail);
        imagedestroy($source);
        
        return $thumbnailPath;
        
    } catch (Exception $e) {
        error_log('Erro ao gerar thumbnail: ' . $e->getMessage());
        return null;
    }
}

function getUploadErrorMessage($errorCode) {
    $messages = [
        UPLOAD_ERR_INI_SIZE => 'O arquivo excede o tamanho máximo permitido pelo servidor',
        UPLOAD_ERR_FORM_SIZE => 'O arquivo excede o tamanho máximo permitido pelo formulário',
        UPLOAD_ERR_PARTIAL => 'O arquivo foi enviado parcialmente',
        UPLOAD_ERR_NO_FILE => 'Nenhum arquivo foi enviado',
        UPLOAD_ERR_NO_TMP_DIR => 'Pasta temporária não encontrada',
        UPLOAD_ERR_CANT_WRITE => 'Falha ao escrever o arquivo no disco',
        UPLOAD_ERR_EXTENSION => 'Uma extensão PHP interrompeu o upload'
    ];
    
    return $messages[$errorCode] ?? 'Erro desconhecido no upload';
}

function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB'];
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

/**
 * API endpoints adicionais
 */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'list':
            // Listar arquivos de uma pasta
            $folder = getUploadFolder($_GET['type'] ?? 'general');
            $files = listUploadedFiles($config['upload_path'] . $folder, $config['base_url'] . $folder . '/');
            
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'files' => $files]);
            break;
            
        case 'delete':
            // Excluir arquivo
            $filePath = $_GET['file'] ?? '';
            $result = deleteUploadedFile($filePath, $config['upload_path']);
            
            header('Content-Type: application/json');
            echo json_encode($result);
            break;
    }
}

function listUploadedFiles($folderPath, $baseUrl) {
    $files = [];
    
    if (!is_dir($folderPath)) {
        return $files;
    }
    
    $items = scandir($folderPath);
    
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        
        $fullPath = $folderPath . '/' . $item;
        
        if (is_file($fullPath)) {
            $files[] = [
                'name' => $item,
                'size' => filesize($fullPath),
                'modified' => filemtime($fullPath),
                'url' => $baseUrl . $item,
                'type' => mime_content_type($fullPath),
                'is_thumbnail' => strpos($item, '_thumb.') !== false
            ];
        }
    }
    
    // Ordenar por data de modificação (mais recente primeiro)
    usort($files, function($a, $b) {
        return $b['modified'] - $a['modified'];
    });
    
    return $files;
}

function deleteUploadedFile($filePath, $basePath) {
    // Validar segurança do caminho
    $fullPath = $basePath . $filePath;
    
    // Verificar se está dentro do diretório de uploads
    $realBasePath = realpath($basePath);
    $realFilePath = realpath($fullPath);
    
    if ($realFilePath === false || strpos($realFilePath, $realBasePath) !== 0) {
        return ['success' => false, 'error' => 'Caminho de arquivo inválido'];
    }
    
    if (!file_exists($fullPath)) {
        return ['success' => false, 'error' => 'Arquivo não encontrado'];
    }
    
    if (!unlink($fullPath)) {
        return ['success' => false, 'error' => 'Erro ao excluir arquivo'];
    }
    
    // Tentar excluir thumbnail também
    $thumbnailPath = str_replace('.', '_thumb.', $fullPath);
    if (file_exists($thumbnailPath)) {
        unlink($thumbnailPath);
    }
    
    return ['success' => true, 'message' => 'Arquivo excluído com sucesso'];
}
?>
