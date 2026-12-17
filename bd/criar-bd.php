<?php
require __DIR__ . '/ligacao.php';
$sql = file_get_contents(__DIR__ . '/esquema.sql');
$bd->exec($sql);
echo "Base de dados criada com sucesso! <a href='../index.php'>Ir para o site</a>";