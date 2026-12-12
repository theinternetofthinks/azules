CREATE TABLE IF NOT EXISTS `PREFIX_logocustomizer_uploads` (
  `id_logocustomizer` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_cart` INT UNSIGNED DEFAULT NULL,
  `id_order` INT UNSIGNED DEFAULT NULL,
  `id_product` INT UNSIGNED NOT NULL,
  `id_product_attribute` INT UNSIGNED DEFAULT NULL,
  `customization_type` VARCHAR(64) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(64) NOT NULL,
  `date_add` DATETIME NOT NULL,
  PRIMARY KEY (`id_logocustomizer`),
  INDEX (`id_cart`),
  INDEX (`id_order`),
  INDEX (`id_product`)
) ENGINE_TYPE DEFAULT CHARSET=utf8mb4;
