namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        // Veritabanından çekilen çağrıları son eklenenlerden başlayarak alıyoruz
        $cagrilar = DB::table('cagrilar')->orderBy('id', 'desc')->limit(10)->get();

        return view('welcome', compact('cagrilar'));
    }
}