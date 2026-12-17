<?php
if (function_exists('mysqli_connect')) { return; }

final class SqliteFfi {
    public static ?FFI $ffi = null;
    public static function ffi(): FFI {
        if (self::$ffi === null) {
            self::$ffi = FFI::cdef('
                int sqlite3_open(const char *f, void **db);
                int sqlite3_close(void *db);
                int sqlite3_busy_timeout(void *db, int ms);
                const char *sqlite3_errmsg(void *db);
                int sqlite3_prepare_v2(void *db, const char *sql, int n, void **st, const char **tail);
                int sqlite3_step(void *st);
                int sqlite3_reset(void *st);
                int sqlite3_clear_bindings(void *st);
                int sqlite3_finalize(void *st);
                int sqlite3_bind_null(void *st, int i);
                int sqlite3_bind_int64(void *st, int i, long long v);
                int sqlite3_bind_double(void *st, int i, double v);
                int sqlite3_bind_text(void *st, int i, const char *v, int n, long long d);
                int sqlite3_column_count(void *st);
                const char *sqlite3_column_name(void *st, int n);
                int sqlite3_column_type(void *st, int c);
                const char *sqlite3_column_text(void *st, int c);
                long long sqlite3_last_insert_rowid(void *db);
                int sqlite3_changes(void *db);
            ', 'libsqlite3.so.0');
        }
        return self::$ffi;
    }
}
final class FakeConn { public $db; public string $err=''; public int $iid=0; public int $aff=0; public bool $closed=false; }
final class FakeRes { public array $rows; public int $pos=0; function __construct(array $r){$this->rows=$r;} }
final class FakeStmt { public FakeConn $c; public $st=null; public string $types=''; public array $refs=[]; public ?FakeRes $res=null; public int $aff=0; }
$GLOBALS['__cerr']='';

function __rows($ffi,$st){
    $n=$ffi->sqlite3_column_count($st); $cols=[];
    for($i=0;$i<$n;$i++){ $cols[]=(string)$ffi->sqlite3_column_name($st,$i); }
    $rows=[];
    while(true){
        $rc=$ffi->sqlite3_step($st);
        if($rc===100){ $r=[];
            for($i=0;$i<$n;$i++){
                if($ffi->sqlite3_column_type($st,$i)===5){ $r[$cols[$i]]=null; }
                else { $v=$ffi->sqlite3_column_text($st,$i); $r[$cols[$i]]=$v===null?'':(string)$v; }
            }
            $rows[]=$r;
        } elseif($rc===101){ break; } else { return null; }
    }
    return $rows;
}
function mysqli_connect($h=null,$u=null,$p=null,$d=null){
    $path=getenv('FASHIONIA_SQLITE_DB');
    $ffi=SqliteFfi::ffi(); $pp=$ffi->new('void*');
    if($ffi->sqlite3_open($path,FFI::addr($pp))!==0){ $GLOBALS['__cerr']='open failed'; return false; }
    $c=new FakeConn; $c->db=$pp; $ffi->sqlite3_busy_timeout($pp,5000); return $c;
}
function mysqli_connect_error(){ return $GLOBALS['__cerr']?:null; }
function mysqli_set_charset($c,$s){ return true; }
function mysqli_error($c){ return $c->err; }
function mysqli_insert_id($c){ return $c->iid; }
function mysqli_close($c){ return true; }
function mysqli_query($c,$sql){
    $ffi=SqliteFfi::ffi(); $st=$ffi->new('void*');
    if($ffi->sqlite3_prepare_v2($c->db,$sql,-1,FFI::addr($st),null)!==0){ $c->err=(string)$ffi->sqlite3_errmsg($c->db); return false; }
    if($ffi->sqlite3_column_count($st)>0){
        $rows=__rows($ffi,$st); $ffi->sqlite3_finalize($st);
        if($rows===null){ $c->err=(string)$ffi->sqlite3_errmsg($c->db); return false; }
        return new FakeRes($rows);
    }
    $rc=$ffi->sqlite3_step($st); $ffi->sqlite3_finalize($st);
    if($rc!==101){ $c->err=(string)$ffi->sqlite3_errmsg($c->db); return false; }
    $c->iid=(int)$ffi->sqlite3_last_insert_rowid($c->db); $c->aff=(int)$ffi->sqlite3_changes($c->db);
    return true;
}
function mysqli_prepare($c,$sql){
    $ffi=SqliteFfi::ffi(); $st=$ffi->new('void*');
    if($ffi->sqlite3_prepare_v2($c->db,$sql,-1,FFI::addr($st),null)!==0){ $c->err=(string)$ffi->sqlite3_errmsg($c->db); return false; }
    $s=new FakeStmt; $s->c=$c; $s->st=$st; return $s;
}
function mysqli_stmt_bind_param($s,$types,&...$vars){ $s->types=$types; $s->refs=[]; foreach($vars as $k=>&$v){ $s->refs[$k]=&$v; } return true; }
function mysqli_stmt_execute($s){
    $ffi=SqliteFfi::ffi(); $ffi->sqlite3_reset($s->st); $ffi->sqlite3_clear_bindings($s->st);
    for($i=0;$i<strlen($s->types);$i++){
        $v=$s->refs[$i]??null; $t=$s->types[$i]; $ix=$i+1;
        if($v===null){ $ffi->sqlite3_bind_null($s->st,$ix); }
        elseif($t==='i'){ $ffi->sqlite3_bind_int64($s->st,$ix,(int)$v); }
        elseif($t==='d'){ $ffi->sqlite3_bind_double($s->st,$ix,(float)$v); }
        else { $x=(string)$v; $ffi->sqlite3_bind_text($s->st,$ix,$x,strlen($x),-1); }
    }
    if($ffi->sqlite3_column_count($s->st)>0){
        $rows=__rows($ffi,$s->st);
        if($rows===null){ $s->c->err=(string)$ffi->sqlite3_errmsg($s->c->db); return false; }
        $s->res=new FakeRes($rows); $s->aff=count($rows); return true;
    }
    $rc=$ffi->sqlite3_step($s->st);
    if($rc!==101){ $s->c->err=(string)$ffi->sqlite3_errmsg($s->c->db); return false; }
    $s->res=null; $s->aff=(int)$ffi->sqlite3_changes($s->c->db); $s->c->iid=(int)$ffi->sqlite3_last_insert_rowid($s->c->db);
    return true;
}
function mysqli_stmt_get_result($s){ return $s->res ?? new FakeRes([]); }
function mysqli_stmt_affected_rows($s){ return $s->aff; }
function mysqli_stmt_close($s){ if($s->st!==null){ SqliteFfi::ffi()->sqlite3_finalize($s->st); $s->st=null; } return true; }
function mysqli_fetch_assoc($r){ if(!($r instanceof FakeRes)||$r->pos>=count($r->rows)) return null; return $r->rows[$r->pos++]; }
function mysqli_num_rows($r){ return $r instanceof FakeRes ? count($r->rows) : 0; }
function mysqli_begin_transaction($c){ return (bool)mysqli_query($c,'BEGIN'); }
function mysqli_commit($c){ return (bool)mysqli_query($c,'COMMIT'); }
function mysqli_rollback($c){ return (bool)mysqli_query($c,'ROLLBACK'); }
