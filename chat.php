<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - SkajuMart</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .chat-container { height: calc(100vh - 4.5rem); }
        .scroll-hidden::-webkit-scrollbar { width: 6px; }
        .scroll-hidden::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    </style>
</head>
<body class="bg-gray-100 h-screen overflow-hidden flex flex-col">

    <header class="bg-white shadow-sm h-16 flex items-center px-6 gap-4 border-b border-gray-200">
        <a href="Home.php" class="w-10 h-10 rounded-full bg-gray-100 text-gray-600 hover:bg-gray-200 hover:text-red-600 flex items-center justify-center transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m15 18-6-6 6-6"/></svg>
        </a>
        <h1 class="text-xl font-bold text-gray-800">Kotak Masuk</h1>
    </header>

    <main class="flex-1 max-w-7xl w-full mx-auto p-4 flex gap-4 chat-container">
        
        <!-- Sidebar Kiri -->
        <aside class="w-1/3 bg-white rounded-xl shadow-sm border border-gray-200 overflow-y-auto scroll-hidden hidden md:block">
            <div class="p-4 border-b border-gray-100 font-semibold text-gray-700">Semua Pesan</div>
            <div class="p-4 border-b border-gray-50 flex items-center gap-3 cursor-pointer bg-red-50 border-l-4 border-l-red-500">
                <div class="w-10 h-10 rounded-full bg-red-500 text-white flex items-center justify-center font-bold">L</div>
                <div class="flex-1">
                    <h3 class="text-sm font-bold text-gray-800">SkajuMart Official</h3>
                    <p class="text-xs text-gray-500 truncate">Ruang obrolan aktif...</p>
                </div>
            </div>
        </aside>

        <!-- Sidebar Kanan -->
        <section class="flex-1 bg-white rounded-xl shadow-sm border border-gray-200 flex flex-col overflow-hidden relative">
            
            <div class="p-4 border-b border-gray-200 flex items-center gap-3 bg-gray-50">
                <div class="w-10 h-10 rounded-full bg-red-500 text-white flex items-center justify-center font-bold">L</div>
                <div>
                    <h2 class="text-sm font-bold text-gray-800">SkajuMart(Penjual)</h2>
                    <span class="text-xs text-red-600 font-medium flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-red-500 block"></span> Online</span>
                </div>
            </div>

            <!-- Chat Box -->
            <div id="chat-box" class="flex-1 p-4 overflow-y-auto scroll-hidden flex flex-col gap-3 bg-gray-50">
                <!-- Pesan muncul di sini -->
            </div>

            <!-- Form Input -->
            <div class="bg-white border-t border-gray-200 p-3">
                <div id="file-preview" class="text-xs text-red-600 font-semibold hidden mb-2 px-2">📷 1 Foto siap dikirim</div>
                
                <form id="chat-form" class="flex gap-2 items-end">
                    <!-- Tombol Upload File -->
                    <label class="w-10 h-10 bg-gray-100 hover:bg-gray-200 rounded-lg flex items-center justify-center cursor-pointer text-gray-600 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                        <input type="file" id="chat-image" accept="image/*" class="hidden">
                    </label>

                    <!-- Text Area -->
                    <textarea id="chat-input" class="flex-1 border border-gray-300 rounded-lg px-4 py-2 text-sm focus:outline-none focus:border-red-500 resize-none h-10 min-h-[40px] max-h-[100px]" placeholder="Ketik pesan..."></textarea>
                    
                    <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-5 py-2 h-10 rounded-lg font-medium transition-colors text-sm flex items-center gap-2">
                        Kirim
                    </button>
                </form>
            </div>
        </section>
    </main>

    <script>

        const chatBox = document.getElementById('chat-box');
        const chatForm = document.getElementById('chat-form');
        const chatInput = document.getElementById('chat-input');
        const chatImage = document.getElementById('chat-image');
        const filePreview = document.getElementById('file-preview');

        // Indikator file terpilih
        chatImage.addEventListener('change', () => {
            if(chatImage.files.length > 0) {
                filePreview.classList.remove('hidden');
            } else {
                filePreview.classList.add('hidden');
            }
        });

        chatInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                chatForm.dispatchEvent(new Event('submit'));
            }
        });

        async function fetchMessages() {
            try {
                const response = await fetch(`ambil_pesan.php?user1=${myUserId}&user2=${targetUserId}`);
                const data = await response.json();
                
                let isScrolledToBottom = chatBox.scrollHeight - chatBox.clientHeight <= chatBox.scrollTop + 10;
                chatBox.innerHTML = ''; 
                
                data.forEach(msg => {
                    const isMe = msg.pengirim_id == myUserId;
                    
                    // Cek jika ada lampiran gambar
                    let imageHtml = msg.gambar ? `<img src="${msg.gambar}" class="w-full max-w-[200px] rounded-lg mb-2 object-cover" alt="Foto">` : '';
                    
                    const bubbleHtml = `
                        <div class="max-w-[75%] ${isMe ? 'self-end bg-red-100' : 'self-start bg-white border border-gray-200'} rounded-2xl p-3 shadow-sm text-sm text-gray-800 break-words">
                            ${imageHtml}
                            ${msg.isi_pesan ? msg.isi_pesan.replace(/\\n/g, '<br>') : ''}
                            <span class="block text-[10px] text-gray-400 mt-1 text-right">${new Date(msg.waktu).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</span>
                        </div>
                    `;
                    chatBox.innerHTML += bubbleHtml;
                });

                if (isScrolledToBottom) chatBox.scrollTop = chatBox.scrollHeight;
            } catch (error) {
                console.error("Error mengambil pesan:", error);
            }
        }

        chatForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const text = chatInput.value.trim();
            const file = chatImage.files[0];
            
            // Cegah kirim jika form kosong
            if (!text && !file) return;

            // Gunakan FormData karena mengirim file
            const formData = new FormData();
            formData.append('pengirim_id', myUserId);
            formData.append('penerima_id', targetUserId);
            formData.append('isi_pesan', text);
            if(file) formData.append('gambar', file);

            // Kosongkan form seketika agar terasa responsif
            chatInput.value = '';
            chatImage.value = '';
            filePreview.classList.add('hidden');
            
            await fetch('kirim_pesan.php', {
                method: 'POST',
                body: formData
            });

            await fetchMessages(); 
            chatBox.scrollTop = chatBox.scrollHeight; 
        });

        fetchMessages().then(() => chatBox.scrollTop = chatBox.scrollHeight);
        setInterval(fetchMessages, 2000);
    </script>
</body>
</html>