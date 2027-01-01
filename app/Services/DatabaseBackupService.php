<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use RuntimeException;
class DatabaseBackupService {
 public function run():string {
  if(!config('evently_backup.enabled'))throw new RuntimeException('Database backup disabled');
  $key=base64_decode((string)config('evently_backup.key'),true);
  if($key===false||strlen($key)!==32||!extension_loaded('sodium'))throw new RuntimeException('Invalid backup encryption configuration');
  $connection=DB::connection();
  if($connection->getDriverName()!=='mysql')throw new RuntimeException('Only MySQL/MariaDB backups are supported');
  $cfg=$connection->getConfig();
  $database=$connection->getDatabaseName();
  if(!preg_match('/^[A-Za-z0-9_-]+$/D',$database)||str_starts_with($database,'-'))throw new RuntimeException('Invalid database name');
  $dir=storage_path('app/backups');
  if(!is_dir($dir)&&!mkdir($dir,0700,true)&&!is_dir($dir))throw new RuntimeException('Cannot create private backup directory');
  if(is_link($dir)||realpath($dir)!==realpath(storage_path('app')).DIRECTORY_SEPARATOR.'backups')throw new RuntimeException('Unsafe backup directory');
  if(DIRECTORY_SEPARATOR==='/'&&!chmod($dir,0700))throw new RuntimeException('Cannot secure backup directory');
  $name='evently-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(8)).'.evbk';
  $partial=$dir.DIRECTORY_SEPARATOR.$name.'.partial';
  $oldMask=umask(0077);
  try{$stream=fopen($partial,'xb');}finally{umask($oldMask);}
  if(!$stream)throw new RuntimeException('Cannot open backup');
  try{
   $writer=new EncryptedBackupWriter($stream,$key);
   $args=[(string)config('evently_backup.binary'),'--single-transaction','--quick','--skip-lock-tables','--no-tablespaces','--hex-blob','--default-character-set=utf8mb4','--user='.(string)$cfg['username']];
   if(!empty($cfg['unix_socket']))$args[]='--socket='.$cfg['unix_socket'];
   else{$args[]='--host='.(string)$cfg['host'];$args[]='--port='.(string)$cfg['port'];}
   $args[]='--';$args[]=$database;
   // No shell or password argument; credentials are passed only to the local child process.
   $process=new Process($args,null,['MYSQL_PWD'=>(string)($cfg['password']??'')],null,600);
   $bytes=0;
   $process->run(function($type,$buffer)use($writer,$process,&$bytes){
    if($type===Process::OUT){$writer->append($buffer);$bytes+=strlen($buffer);$process->clearOutput();}
    else{$process->clearErrorOutput();}
   });
   if(!$process->isSuccessful()||$bytes===0)throw new RuntimeException('Database dump failed');
   $writer->finish();fclose($stream);$stream=null;
   if(!rename($partial,$dir.DIRECTORY_SEPARATOR.$name))throw new RuntimeException('Cannot finalize backup');
   return $name;
  }catch(\Throwable $e){
   if(is_resource($stream))fclose($stream);
   if(is_file($partial))unlink($partial);
   throw new RuntimeException('Encrypted database backup failed');
  }
 }
}
