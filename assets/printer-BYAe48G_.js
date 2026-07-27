function P(n){const o=n.paper_size||"80mm",a=o==="80mm",f=parseInt(n.characters_per_line||"")||(a?48:32),t=parseInt(n.font_size||"")||(a?12:10);return{paperSize:o,is80:a,cpl:f,baseFontSize:t}}const s={name:17,qty:6,price:6,total:9},R=s.name+s.qty+s.price+s.total+3;function b(n){return(Number(n)||0).toLocaleString("en-PK")}function l(n){return(Number(n)||0).toLocaleString("en-PK",{minimumFractionDigits:2,maximumFractionDigits:2})}function u(n,o){return n.length>=o?n.substring(0,o):" ".repeat(Math.floor((o-n.length)/2))+n}function i(n,o){return n.length>=o?n.substring(0,o):" ".repeat(o-n.length)+n}function y(n,o){return n.length>=o?n.substring(0,o):n+" ".repeat(o-n.length)}function m(n){return"-".repeat(n)}function _(n){return"=".repeat(n)}function T(n,o){const{is80:a,baseFontSize:f}=P(o),t=a?"80mm":"58mm";return`<!DOCTYPE html><html><head><title>Receipt</title>
<style>
@page{size:${t} auto;margin:0;}
@media print{
  *{-webkit-print-color-adjust:exact;print-color-adjust:exact;}
  @page{margin:0;}
}
body{
  font-family:'Courier New','Consolas',monospace;
  font-size:${f}px;
  font-weight:700;
  line-height:0.95;
  margin:0;
  padding:1px;
  color:#000;
  background:#fff;
  width:${t};
  white-space:pre;
}
</style></head><body>${n}</body></html>`}function C(n,o){const a=n.company_name||"Steel POS",{cpl:f}=P(o),t=Math.min(R,f),r=Math.floor(t/2),p=t-r;let e="";return e+=u(a,t)+`
`,n.company_address&&(e+=u(n.company_address,t)+`
`),n.company_phone&&(e+=u("Tel: "+n.company_phone,t)+`
`),e+=_(t)+`
`,e+=u("SALE INVOICE",t)+`
`,e+=m(t)+`
`,e+="Bill #: "+n.invoice_number+`
`,e+="Date  : "+n.date+`
`,n.customer_name&&(e+="Cust  : "+n.customer_name+`
`),n.customer_phone&&(e+="Phone : "+n.customer_phone+`
`),n.previous_balance!==void 0&&n.previous_balance!==null&&Number(n.previous_balance)>0&&(e+="Prev  : "+l(Number(n.previous_balance))+`
`),e+=m(t)+`
`,e+=y("Item",s.name)+" "+i("Qty",s.qty)+" "+i("Price",s.price)+" "+i("Total",s.total)+`
`,e+=m(t)+`
`,n.items.forEach(c=>{const g=c.name.length>s.name?c.name.substring(0,s.name):c.name,S=String(c.quantity);e+=y(g,s.name)+" "+i(S,s.qty)+" "+i(b(c.unit_price),s.price)+" "+i(b(c.total),s.total)+`
`,c.cutting_charges&&c.cutting_charges>0&&(e+="  Cut: "+b(c.cutting_charges)+`
`)}),e+=m(t)+`
`,e+="Subtotal"+" ".repeat(r-8)+i(l(n.subtotal),p)+`
`,n.cutting_charges&&n.cutting_charges>0&&(e+="Cutting"+" ".repeat(r-7)+i(l(n.cutting_charges),p)+`
`),n.loading_charges&&n.loading_charges>0&&(e+="Loading"+" ".repeat(r-7)+i(l(n.loading_charges),p)+`
`),n.discount&&n.discount>0&&(e+="Discount"+" ".repeat(r-8)+i("-"+l(n.discount),p)+`
`),e+=_(t)+`
`,e+="TOTAL"+" ".repeat(r-5)+i(l(n.total),p)+`
`,e+="Paid"+" ".repeat(r-4)+i(l(n.paid),p)+`
`,n.due>0&&(e+="DUE"+" ".repeat(r-3)+i(l(n.due),p)+`
`),n.current_balance!==void 0&&n.current_balance!==null&&Number(n.current_balance)!==0&&(e+="Balance"+" ".repeat(r-7)+i(l(Number(n.current_balance)),p)+`
`),e+=_(t)+`
`,e+="Method: "+n.payment_type.toUpperCase()+`
`,o.footer_text&&(e+=m(t)+`
`,e+=u(o.footer_text,t)+`
`),e+=m(t)+`
`,e+=u("Thank You!",t)+`
`,e+=_(t)+`
`,e}function I(n,o){const a=n.company_name||"Steel POS",f=n.party_type==="customer"?"Customer":"Supplier",{cpl:t}=P(o),r=Math.min(R,t),p=Math.floor(r/2),e=r-p;let c="";return c+=u(a,r)+`
`,n.company_address&&(c+=u(n.company_address,r)+`
`),n.company_phone&&(c+=u("Tel: "+n.company_phone,r)+`
`),c+=_(r)+`
`,c+=u("PAYMENT RECEIPT",r)+`
`,c+=m(r)+`
`,c+="Receipt: "+n.receipt_number+`
`,c+="Date   : "+n.date+`
`,c+=f+": "+n.party_name+`
`,n.party_phone&&(c+="Phone  : "+n.party_phone+`
`),c+=m(r)+`
`,c+="Prev Bal"+" ".repeat(p-8)+i(l(n.previous_balance),e)+`
`,c+="Received"+" ".repeat(p-8)+i(l(n.paid_amount),e)+`
`,c+=_(r)+`
`,c+="Remaining"+" ".repeat(p-9)+i(l(n.remaining_balance),e)+`
`,c+=_(r)+`
`,c+="Method : "+n.payment_method.replace("_"," ").toUpperCase()+`
`,n.reference_number&&(c+="Ref    : "+n.reference_number+`
`),n.notes&&(c+="Notes  : "+n.notes+`
`),c+=m(r)+`
`,c+=u("Thank You!",r)+`
`,c+=_(r)+`
`,c}function O(n,o){const a=n.company_name||"Steel POS",{cpl:f}=P(o),t=Math.min(R,f),r=Math.floor(t/2),p=t-r;let e="";return e+=u(a,t)+`
`,n.company_address&&(e+=u(n.company_address,t)+`
`),n.company_phone&&(e+=u("Tel: "+n.company_phone,t)+`
`),e+=_(t)+`
`,e+=u("PURCHASE INVOICE",t)+`
`,e+=m(t)+`
`,e+="Bill #: "+n.invoice_number+`
`,e+="Date  : "+n.date+`
`,e+="Suple : "+n.supplier_name+`
`,n.supplier_phone&&(e+="Phone : "+n.supplier_phone+`
`),e+=m(t)+`
`,e+=y("Item",s.name)+" "+i("Qty",s.qty)+" "+i("Price",s.price)+" "+i("Total",s.total)+`
`,e+=m(t)+`
`,n.items.forEach(c=>{const g=c.name.length>s.name?c.name.substring(0,s.name):c.name;e+=y(g,s.name)+" "+i(String(c.quantity),s.qty)+" "+i(b(c.unit_price),s.price)+" "+i(b(c.total),s.total)+`
`}),e+=m(t)+`
`,e+="Subtotal"+" ".repeat(r-8)+i(l(n.subtotal),p)+`
`,n.tax>0&&(e+="Tax"+" ".repeat(r-3)+i(l(n.tax),p)+`
`),n.discount>0&&(e+="Discount"+" ".repeat(r-8)+i("-"+l(n.discount),p)+`
`),e+=_(t)+`
`,e+="TOTAL"+" ".repeat(r-5)+i(l(n.total),p)+`
`,e+="Paid"+" ".repeat(r-4)+i(l(n.paid),p)+`
`,n.due>0&&(e+="DUE"+" ".repeat(r-3)+i(l(n.due),p)+`
`),e+=_(t)+`
`,e+="Method: "+n.payment_type.toUpperCase()+`
`,e+=m(t)+`
`,e+=u("Thank You!",t)+`
`,e+=_(t)+`
`,e}function U(n,o){const a=n.company_name||"Steel POS",{cpl:f}=P(o),t=Math.min(R,f);let r="";r+=u(a,t)+`
`,n.company_address&&(r+=u(n.company_address,t)+`
`),n.company_phone&&(r+=u("Tel: "+n.company_phone,t)+`
`),r+=_(t)+`
`,r+=u((n.party_type==="customer"?"CUSTOMER":"SUPPLIER")+" LEDGER",t)+`
`,r+="Name: "+n.party_name+`
`,n.party_id_number&&(r+="ID  : "+n.party_id_number+`
`),r+="Date: "+new Date().toLocaleDateString()+`
`,r+=m(t)+`
`;const p=7,e=12,c=Math.max(t-p-e*2-2,8);r+=y("Date",p)+" "+y("Description",c)+" "+i("IN",e)+" "+i("OUT",e)+`
`,r+=m(t)+`
`,n.entries.forEach(h=>{const E=h.date.length>p?h.date.substring(0,p):h.date,d=h.description.length>c?h.description.substring(0,c):h.description;r+=y(E,p)+" "+y(d,c)+" "+i(h.credit>0?l(h.credit):"-",e)+" "+i(h.debit>0?l(h.debit):"-",e)+`
`}),r+=m(t)+`
`;const g=Math.floor(t/2),S=t-g;return r+="Total IN"+" ".repeat(g-8)+i(l(n.total_credit),S)+`
`,r+="Total OUT"+" ".repeat(g-9)+i(l(n.total_debit),S)+`
`,r+=_(t)+`
`,r+=u("Thank You!",t)+`
`,r+=_(t)+`
`,r}function v(){var n;return!!((n=window.electronAPI)!=null&&n.isElectron)}async function D(){return v()?await window.electronAPI.getPrinters():[]}async function M(){return v()?await window.electronAPI.getSavedPrinter():""}async function N(n){return v()?await window.electronAPI.savePrinter(n):!1}async function L(n){if(v()){const f=await window.electronAPI.getSavedPrinter(),t=await window.electronAPI.printReceipt(n,f||"");t.success||console.error("Print failed:",t.error);return}const o=new Blob([n],{type:"text/html"}),a=URL.createObjectURL(o);window.open(a,"_blank"),setTimeout(()=>URL.revokeObjectURL(a),3e4)}async function k(n,o={}){await L(T(w(C(n,o)),o))}async function A(n,o={}){await L(T(w(I(n,o)),o))}async function W(n,o={}){await L(T(w(O(n,o)),o))}async function q(n,o={}){await L(T(w(U(n,o)),o))}function x(n,o={}){const a=T(w(C(n,o)),o),f=new Blob([a],{type:"text/html"}),t=URL.createObjectURL(f),r=document.createElement("a");r.href=t,r.download=`${n.invoice_number||"receipt"}.html`,document.body.appendChild(r),r.click(),document.body.removeChild(r),setTimeout(()=>URL.revokeObjectURL(t),5e3)}function w(n){return n.replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;")}export{q as a,W as b,A as c,x as d,M as e,D as g,v as i,k as p,N as s};
