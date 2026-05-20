<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Completed - GrapeTask</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* 100% JetBrains Mono for that high-end Tech/SaaS look */
        @import url('https://fonts.googleapis.com/css2?family=JetBrains+Mono:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400&display=swap');
        
        body { font-family: 'JetBrains Mono', monospace; }
    </style>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: { 
                            orange: '#ed5623',       
                            dark: '#1d2b3c',         
                            gray: '#667085',         
                            lightBg: '#f5f5f5',      
                            purpleBox: '#f5f5ff',    
                            success: '#00ac4f',
                            info: '#2b6cb0' 
                        }
                    },
                    boxShadow: {
                        'card': '0px 12px 40px rgba(29, 43, 60, 0.08)',
                        'innerCard': '0px 2px 10px rgba(0, 0, 0, 0.02)',
                        'btn': '0px 6px 20px rgba(237, 86, 35, 0.25)',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-brand-lightBg min-h-screen py-10 px-4 flex items-center justify-center antialiased text-brand-dark tracking-tight">

    <div class="max-w-[480px] w-full bg-white rounded-[24px] shadow-card overflow-hidden border border-gray-100 relative">

        <div class="bg-brand-dark py-7 px-8 relative border-t-[5px] border-brand-orange text-center flex flex-col items-center overflow-hidden">
            <div class="absolute inset-0 opacity-[0.04]" style="background-image: radial-gradient(#ffffff 1px, transparent 1px); background-size: 14px 14px;"></div>
            <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-48 h-16 bg-brand-orange/20 blur-2xl rounded-full"></div>
            
            <img 
                src="https://portal.grapetask.co/uploads/lmslogo.png" 
                alt="GrapeTask" 
                class="h-9 object-contain relative z-10 drop-shadow-lg" 
            />
        </div>

        <div class="w-full bg-[#f8f9fa] border-b border-gray-100 overflow-hidden flex justify-center items-center">
            <img 
                src="https://portal.grapetask.co/uploads/assets/banner-email.png" 
                alt="Task Banner" 
                class="w-full h-auto block object-contain"
            />
        </div>

        <div class="px-7 pb-8 bg-white relative pt-8">
            
            <div class="text-center mb-7 px-2">
                <h1 class="text-[19px] font-extrabold text-brand-success mb-4 tracking-tighter uppercase">
                    [ Order_Completed ]
                </h1>
                
                <p class="text-[13.5px] text-brand-gray leading-relaxed mb-4">
                    Hello <span class="font-bold text-brand-orange">{{ $notifiable->fname }}</span>!
                </p>

                <div class="text-[13px] text-brand-gray leading-relaxed space-y-2">
                    @if($role === 'Client')
                        <p>Your order <span class="font-extrabold text-brand-dark">#{{ $order->id }}</span> has been successfully completed and finalized.</p>
                        <p>Thank you for choosing GrapeTask!</p>
                    @else
                        <p>Great news! Order <span class="font-extrabold text-brand-dark">#{{ $order->id }}</span> is successfully completed.</p>
                    @endif
                </div>
            </div>
            
            <div class="bg-brand-purpleBox rounded-[16px] p-1.5 mb-6 border border-brand-success/20 shadow-sm relative overflow-hidden group">
                <div class="bg-white rounded-[12px] p-5 shadow-innerCard relative z-10">
                    
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center py-3 border-b border-gray-100 border-dashed">
                        <span class="text-[11.5px] text-brand-gray uppercase tracking-widest font-semibold mb-1 sm:mb-0">Order_ID</span>
                        <span class="text-[13.5px] text-brand-dark font-extrabold">#{{ $order->id }}</span>
                    </div>

                    @if($role !== 'Client')
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center py-3 border-b border-gray-100 border-dashed">
                        <span class="text-[11.5px] text-brand-gray uppercase tracking-widest font-semibold mb-1 sm:mb-0">Payout_Amount</span>
                        <span class="text-[13.5px] text-brand-success font-extrabold">${{ $payoutData['amount'] ?? 0 }}</span>
                    </div>
                    @endif

                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center pt-3">
                        <span class="text-[11.5px] text-brand-gray uppercase tracking-widest font-semibold mb-1 sm:mb-0">Sys_Status</span>
                        <div class="flex items-center gap-2 bg-[#e6f7ed] px-2.5 py-1.5 rounded-md border border-[#cceadc]">
                            <span class="w-2 h-2 rounded-full bg-brand-success animate-pulse shadow-[0_0_8px_#00ac4f]"></span>
                            <span class="text-[11px] text-brand-success font-extrabold uppercase tracking-widest">Finalized</span>
                        </div>
                    </div>

                </div>
            </div>

            @if($role === 'Client')
                <div class="bg-[#f5f9ff] border border-[#d1e3ff] rounded-[12px] p-3 mb-8 text-center shadow-inner">
                    <p class="text-[11.5px] text-brand-info font-bold tracking-wide leading-relaxed">
                        ⭐ Please take a moment to leave a review for the expert to help them grow!
                    </p>
                </div>
            @else
                <div class="bg-[#f0fdf4] border border-[#bbf7d0] rounded-[12px] p-3 mb-8 text-center shadow-inner">
                    <p class="text-[11.5px] text-[#166534] font-bold tracking-wide leading-relaxed uppercase">
                        💰 An amount of ${{ $payoutData['amount'] ?? 0 }} has been added to your wallet.
                    </p>
                </div>
            @endif

            <a href="{{ url('/orders/' . $order->id) }}" class="flex items-center justify-center gap-3 w-full bg-brand-orange text-white font-extrabold text-[13.5px] uppercase tracking-widest py-4 rounded-[14px] hover:bg-[#d9491a] transition-all duration-300 shadow-btn hover:shadow-[0_8px_25px_rgba(237,86,35,0.4)] transform hover:-translate-y-1">
                View_Order
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
            </a>
            
        </div>

        <div class="bg-gray-50 p-6 text-center border-t border-gray-100">
            <p class="text-[11.5px] text-brand-gray mb-2 font-medium">
                GrapeTask • If you have any questions, <a href="mailto:support@grapetask.co" class="text-brand-orange font-bold hover:underline transition-all">contact support.</a>
            </p>
            <p class="text-[10px] text-gray-400 tracking-[0.2em] uppercase font-bold">
                © {{ date('Y') }} GRAPETASK.
            </p>
        </div>

    </div>

</body>
</html>