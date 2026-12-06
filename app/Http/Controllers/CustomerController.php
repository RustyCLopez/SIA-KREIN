<?php
namespace App\Http\Controllers;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
class CustomerController extends Controller {
 public function index(Request $request): View {
  $customers=Customer::withExists(['solarInquiries as has_inquiries', 'solarInquiries as has_unreviewed_inquiry' => fn($q) => $q->where('status', 'New')])->when($request->search,fn($q,$s)=>$q->where('full_name','like',"%$s%")->orWhere('phone','like',"%$s%"))->latest()->paginate(10)->withQueryString();
  return view('customers.index',compact('customers'));
 }
 public function create(): View { return view('customers.create',['customer'=>new Customer]); }
 public function store(Request $request): RedirectResponse {
  $data=$request->validate(['full_name'=>'required|string|max:150','email'=>'nullable|email|max:150|unique:customers,email','phone'=>'required|string|min:7|max:30','address'=>'required|string|max:1000','electric_provider'=>'nullable|string|max:100','monthly_bill'=>'required|numeric|min:0','status'=>'required|in:Inquiry,For Assessment,Quoted,Approved,Declined,Completed','notes'=>'nullable|string']);
  $customer = Customer::create($data);

return redirect()
    ->route('customers.assessment-options', $customer)
    ->with('success', 'Customer registered successfully.');
 }
 public function assessmentOptions(Customer $customer): View
{
    return view('customers.assessment-options', compact('customer'));
}
 public function edit(Customer $customer): View { return view('customers.edit',compact('customer')); }
 public function update(Request $request,Customer $customer): RedirectResponse {
  $data=$request->validate(['full_name'=>'required|string|max:150','email'=>['nullable','email','max:150',Rule::unique('customers')->ignore($customer->id)],'phone'=>'required|string|min:7|max:30','address'=>'required|string|max:1000','electric_provider'=>'nullable|string|max:100','monthly_bill'=>'required|numeric|min:0','status'=>'required|in:Inquiry,For Assessment,Quoted,Approved,Declined,Completed','notes'=>'nullable|string']);
  $customer->update($data); return redirect()->route('customers.index')->with('success','Customer updated.');
 }
 public function destroy(Customer $customer): RedirectResponse { if($customer->jobOrders()->exists()) return back()->with('error','Cannot delete a customer with job orders.'); $customer->delete(); return back()->with('success','Customer deleted.'); }
}
