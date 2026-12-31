// Display only confirmed packages and prices. Amounts and Stripe Price IDs must also be configured privately.
const PRICING = [
  {id:'essential',name:['Ejari assistance','مساعدة إيجاري'],description:['Document review and registration guidance for an eligible tenancy.','مراجعة الوثائق وإرشادات تسجيل عقد إيجار مؤهل.'],price:2500,from:true,service:'ejari-registration'},
  {id:'business',name:['Business address','عنوان الأعمال'],description:['Explore workspace arrangements suited to your business requirements.','استكشف ترتيبات مساحات العمل المناسبة لاحتياجات شركتك.'],price:null,service:'virtual-ejari'},
  {id:'complete',name:['Business support','دعم الأعمال'],description:['Office and licensing support tailored to your plans.','دعم المكاتب والترخيص وفق خططك.'],price:null,service:'business-setup'}
];
if(typeof module!=='undefined')module.exports=PRICING;
