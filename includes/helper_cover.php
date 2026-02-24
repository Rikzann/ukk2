<?php
// =============================================
// Helper: Tampilkan cover buku
// Gunakan: <?= bookCover($buku['CoverBuku'], $buku['Judul'], 'small') ?>
// =============================================

function bookCover($coverFile, $judul = '', $size = 'small') {
    $height = $size === 'large' ? '380px' : '250px';
    $fontSize = $size === 'large' ? '5rem' : '3.5rem';
    
    $uploadPath = BASE_URL . 'uploads/books/' . $coverFile;
    $hasImage = $coverFile && $coverFile !== 'default.jpg' && file_exists($_SERVER['DOCUMENT_ROOT'] . '/MyBooks/uploads/books/' . $coverFile);
    
    if ($hasImage) {
        return "<div style='width:100%;height:{$height};overflow:hidden'>
            <img src='{$uploadPath}' alt='" . htmlspecialchars($judul) . "' 
                 style='width:100%;height:100%;object-fit:cover'
                 onerror=\"this.parentElement.innerHTML='<div style=\\\"width:100%;height:{$height};background:linear-gradient(135deg,#d4b896,#b8916d);display:flex;align-items:center;justify-content:center;font-size:{$fontSize}\\\">📚</div>'\">
        </div>";
    } else {
        return "<div style='width:100%;height:{$height};background:linear-gradient(135deg,#d4b896 0%,#b8916d 50%,#8B6355 100%);display:flex;align-items:center;justify-content:center;font-size:{$fontSize}'>📚</div>";
    }
}
?>
