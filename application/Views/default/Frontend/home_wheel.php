<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8" />
  <title>Ô Vuông May Mắn</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex flex-col items-center justify-center min-h-screen p-6">

  <h1 class="text-3xl font-bold mb-6 text-indigo-700">🎁 Ô Vuông May Mắn</h1>

  <div id="grid" class="grid grid-cols-4 gap-4 mb-6">
    <!-- Các ô sẽ được tạo bằng JS -->
  </div>

  <button id="spin-btn" class="px-6 py-2 bg-indigo-600 text-white font-semibold rounded hover:bg-indigo-700 transition">
    Quay!
  </button>

  <div id="popup"
       class="fixed top-1/3 left-1/2 transform -translate-x-1/2 -translate-y-1/2 
              bg-white text-center text-lg font-bold border border-gray-400 rounded-xl 
              px-6 py-4 shadow-xl hidden z-50">
    <!-- Nội dung popup sẽ hiển thị ở đây -->
  </div>

  <script>
    const rewards = [
      { label: "100 LT", weight: 25 },
      { label: "200 LT", weight: 20 },
      { label: "300 LT", weight: 15 },
      { label: "Thêm lượt", weight: 10 },
      { label: "Mất lượt", weight: 5 },
      { label: "400 LT", weight: 5 },
      { label: "100 LT", weight: 15 },
      { label: "200 LT", weight: 5 },
      { label: "300 LT", weight: 5 },
      { label: "X2 thưởng", weight: 10 },
      { label: "Mất lượt", weight: 5 },
      { label: "500 LT", weight: 5 }
    ];

    const grid = document.getElementById("grid");
    const popup = document.getElementById("popup");
    const spinBtn = document.getElementById("spin-btn");

    // Tạo các ô phần thưởng
    rewards.forEach(r => {
      const cell = document.createElement("div");
      cell.className = "cell w-24 h-24 bg-gray-200 rounded-lg flex items-center justify-center font-semibold transition";
      cell.textContent = r.label;
      grid.appendChild(cell);
    });

    const cells = Array.from(document.querySelectorAll(".cell"));

    function getWeightedRandomIndex(weights) {
      const total = weights.reduce((a, b) => a + b, 0);
      let rand = Math.random() * total;
      for (let i = 0; i < weights.length; i++) {
        if (rand < weights[i]) return i;
        rand -= weights[i];
      }
      return weights.length - 1;
    }

    function showPopup(message) {
      popup.textContent = message;
      popup.classList.remove("hidden");
      setTimeout(() => popup.classList.add("hidden"), 3000);
    }

    let spinning = false;

    spinBtn.addEventListener("click", () => {
      if (spinning) return;
      spinning = true;

      // Reset các ô
      cells.forEach(c => c.classList.remove("bg-yellow-400", "bg-green-500", "text-white"));

      const weights = rewards.map(r => r.weight);
      const winIndex = getWeightedRandomIndex(weights);

      const duration = 5000;
      const interval = 100;
      const totalSteps = duration / interval;
      let step = 0;

      const flashing = setInterval(() => {
        cells.forEach(c => c.classList.remove("bg-yellow-400"));
        const randomIndex = Math.floor(Math.random() * cells.length);
        cells[randomIndex].classList.add("bg-yellow-400");
        step++;

        if (step >= totalSteps) {
          clearInterval(flashing);

          cells.forEach(c => c.classList.remove("bg-yellow-400"));
          cells[winIndex].classList.add("bg-green-500", "text-white");

          showPopup(`🎉 Bạn trúng: ${rewards[winIndex].label}`);
          spinning = false;
        }
      }, interval);
    });
  </script>

</body>
</html>
