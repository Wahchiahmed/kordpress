<?php
$images = ['urban-street', 'minimal-hoodie', 'vintage-cap', 'nature-tote', 'geometric-art', 'typo-hoodie'];

@mkdir('uploads/designs', 0755, true);
@mkdir('uploads/products', 0755, true);

foreach ($images as $name) {
    $img = imagecreatetruecolor(400, 400);
    $color = imagecolorallocate($img, rand(50,200), rand(50,200), rand(50,200));
    $white = imagecolorallocate($img, 255, 255, 255);
    imagefilledrectangle($img, 0, 0, 400, 400, $color);
    imagestring($img, 5, 120, 190, strtoupper($name), $white);
    
    imagejpeg($img, "uploads/designs/{$name}.jpg", 90);
    imagejpeg($img, "uploads/products/{$name}-front.jpg", 90);
    imagejpeg($img, "uploads/products/{$name}-back.jpg", 90);
    if (rand(0,1)) imagejpeg($img, "uploads/products/{$name}-detail.jpg", 90);
    
    imagedestroy($img);
    echo "✅ {$name}<br>";
}
echo "<br>🎉 Images créées !";
?>
