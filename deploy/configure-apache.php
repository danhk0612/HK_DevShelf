<?php
require '/var/www/devshelf/vendor/autoload.php';
$config=new DevShelf\Config();$base=$config->base();
if(!preg_match('#^(?:/[A-Za-z0-9_-]+)*$#D',$base))throw new RuntimeException('Invalid configured URL path');
$build=json_decode(file_get_contents('/var/www/devshelf/public/build-info.json'),true);
if($base!==$build['base'])throw new RuntimeException('DEVSHELF_URL path must match BASE_PATH used to build the frontend');
file_put_contents('/etc/apache2/conf-enabled/devshelf-path.conf',$base===''?'':"Alias $base /var/www/devshelf/public\n");
