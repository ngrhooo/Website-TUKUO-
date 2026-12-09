ALTER TABLE products ADD COLUMN gallery TEXT NULL AFTER image;

UPDATE products SET
  image = 'aset_foto/OvsSI1.webp',
  gallery = '["aset_foto/OvsSI1.webp","aset_foto/OvsSI2.webp","aset_foto/OvsSI3.webp"]'
WHERE id = 1;

UPDATE products SET
  image = 'aset_foto/SambaOGPink1.webp',
  gallery = '["aset_foto/SambaOGPink1.webp","aset_foto/SambaOGPink2.webp","aset_foto/SambaOGPink3.webp"]'
WHERE id = 2;

UPDATE products SET
  image = 'aset_foto/HoodieSI1.webp',
  gallery = '["aset_foto/HoodieSI1.webp","aset_foto/HoodieSI2.webp","aset_foto/HoodieSI3.webp"]'
WHERE id = 3;

UPDATE products SET
  image = 'aset_foto/SpzlBlackPink1.webp',
  gallery = '["aset_foto/SpzlBlackPink1.webp","aset_foto/SpzlBlackPink2.webp","aset_foto/SpzlBlackPink3.webp"]'
WHERE id = 4;

UPDATE products SET
  image = 'aset_foto/CrewneckSI1.webp',
  gallery = '["aset_foto/CrewneckSI1.webp","aset_foto/CrewneckSI2.webp","aset_foto/CrewneckSI3.webp"]'
WHERE id = 5;

UPDATE products SET
  image = 'aset_foto/SpzlOrange1.webp',
  gallery = '["aset_foto/SpzlOrange1.webp","aset_foto/SpzlOrange2.webp","aset_foto/SpzlOrange3.webp"]'
WHERE id = 6;

UPDATE products SET
  image = 'aset_foto/SambaOGPink1.webp',
  gallery = '["aset_foto/SambaOGPink1.webp","aset_foto/SambaOGPink2.webp","aset_foto/SambaOGPink3.webp"]'
WHERE id IN (7, 8);
