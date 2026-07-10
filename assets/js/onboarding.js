(function () {
  const TOTAL_STEPS = 5;
  let currentStep = 1;
  let heightUnit = 'ft';
  let weightUnit = 'kg';
  let bmiData = null;
  let selectedGoal = '';
  let pendingAfterBmi = false;

  const bodyTypes = {
    male: {
      lean_athletic: {
        label: "Lean Athletic",
        image: "assets/images/body-types/lucid-origin_Create_a_minimalist_black_vector_icon_of_a_Lean_Athletic_male_body_type._Full_bo-0.jpg"
      },
      muscular_bulk: {
        label: "Muscular Bulk",
        image: "assets/images/body-types/lucid-origin_Create_a_minimalist_black_vector_icon_of_a_Muscular_Bulk_male_body_type._Full_bo-0.jpg"
      },
      shredded: {
        label: "Shredded Physique",
        image: "assets/images/body-types/lucid-origin_Create_a_minimalist_black_vector_icon_of_a_Shredded_Physique_male_body_type._Ful-0.jpg"
      },
      powerlifter: {
        label: "Powerlifter Build",
        image: "assets/images/body-types/lucid-origin_Create_a_minimalist_black_vector_icon_of_a_Powerlifter_Build_male_body_type._Ful-0.jpg"
      }
    },
    female: {
      toned_lean: {
        label: "Toned & Lean",
        image: "assets/images/body-types/lucid-origin_Create_a_minimalist_black_vector_icon_of_a_Toned_Lean_female_body_type._Full_bod-0.jpg"
      },
      curvy_fit: {
        label: "Curvy Fit",
        image: "assets/images/body-types/lucid-origin_Minimalist_black_vector_silhouette_icon_of_a_standing_female_fitness_figure_full-0.jpg"
      },
      athletic: {
        label: "Athletic Build",
        image: "assets/images/body-types/lucid-origin_Minimalist_black_vector_icon_of_an_athletic_female_silhouette._Full_body_front_v-0.jpg"
      },
      slim_strong: {
        label: "Slim & Strong",
        image: "assets/images/body-types/lucid-origin_Minimalist_black_vector_silhouette_of_a_female_fitness_icon_athletic_balanced_ph-0.jpg"
      }
    }
  };

  const goalLabels = {
    gain_weight_muscle: 'Gain Weight with Muscle Training',
    weight_gain: 'Weight Gain Program',
    lose_weight: 'Lose Weight',
    body_toning: 'Body Toning',
  };

  const steps = document.querySelectorAll('.onboarding-step');
  const progressFill = document.getElementById('progressFill');
  const stepLabel = document.getElementById('stepLabel');
  const prevBtn = document.getElementById('prevBtn');
  const nextBtn = document.getElementById('nextBtn');
  const bmiModal = document.getElementById('bmiModal');
  const generatingOverlay = document.getElementById('generatingOverlay');
  const bodyTypeOptions = document.getElementById('bodyTypeOptions');
  const bodyTypeGoalInput = document.getElementById('bodyTypeGoal');
  const fitnessGoalInput = document.getElementById('fitnessGoal');

  function getHeightCm() {
    if (heightUnit === 'cm') {
      return parseFloat(document.getElementById('heightCm').value) || 0;
    }
    const ft = parseFloat(document.getElementById('heightFt').value) || 0;
    const inches = parseFloat(document.getElementById('heightIn').value) || 0;
    return (ft * 12 + inches) * 2.54;
  }

  function getWeightKg() {
    const val = parseFloat(document.getElementById('weightInput').value) || 0;
    return weightUnit === 'lbs' ? val * 0.453592 : val;
  }

  function updateProgress() {
    const pct = (currentStep / TOTAL_STEPS) * 100;
    progressFill.style.width = pct + '%';
    stepLabel.textContent = 'Step ' + currentStep + ' of ' + TOTAL_STEPS;
    prevBtn.disabled = currentStep === 1;
    nextBtn.textContent = currentStep === TOTAL_STEPS ? 'Generate My Plan' : 'Continue';
  }

  function showStep(n) {
    steps.forEach((s) => s.classList.remove('active'));
    const step = document.querySelector('.onboarding-step[data-step="' + n + '"]');
    if (step) step.classList.add('active');
    currentStep = n;
    updateProgress();
    if (n === 4) renderBodyTypes();
  }

  function validateStep(n) {
    if (n === 1) {
      return document.querySelector('input[name="gender"]:checked');
    }
    if (n === 2) {
      const cm = getHeightCm();
      return cm >= 100 && cm <= 250;
    }
    if (n === 3) {
      const kg = getWeightKg();
      return kg >= 30 && kg <= 300;
    }
    if (n === 4) {
      return bodyTypeGoalInput.value && document.querySelector('input[name="workout_environment"]:checked') && fitnessGoalInput.value;
    }
    if (n === 5) {
      return document.querySelector('input[name="experience_level"]:checked');
    }
    return true;
  }

  function renderBodyTypes() {
    const gender = document.querySelector('input[name="gender"]:checked')?.value || 'male';
    const types = bodyTypes[gender] || bodyTypes.male;
    bodyTypeOptions.innerHTML = '';
    Object.entries(types).forEach(([key, data]) => {
      const labelEl = document.createElement('label');
      labelEl.className = 'option-card';
      labelEl.innerHTML =
        '<input type="radio" name="body_type_radio" value="' +
        key +
        '">' +
        '<img src="' + data.image + '" alt="' + data.label + '" class="option-card__image" loading="lazy">' +
        '<span class="option-card__label">' +
        data.label +
        '</span>';
      bodyTypeOptions.appendChild(labelEl);
    });
    bodyTypeOptions.querySelectorAll('input').forEach((input) => {
      input.addEventListener('change', () => {
        bodyTypeGoalInput.value = input.value;
        bodyTypeOptions.querySelectorAll('.option-card').forEach((c) => c.classList.remove('selected'));
        input.closest('.option-card').classList.add('selected');
      });
    });
  }

  async function fetchBmi() {
    const res = await fetch('api/onboarding.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'bmi',
        height_cm: getHeightCm(),
        weight_kg: getWeightKg(),
      }),
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.error || 'BMI calculation failed');
    return data.data;
  }

  function openBmiModal(data) {
    bmiData = data;
    document.getElementById('modalBmi').textContent = data.bmi;
    document.getElementById('modalMessage').textContent = data.message;
    const suggested = goalLabels[data.suggested_goal] || data.suggested_goal;
    document.getElementById('aiSuggestedLabel').textContent = suggested;
    bmiModal.classList.add('open');
    bmiModal.setAttribute('aria-hidden', 'false');
  }

  function closeBmiModal() {
    bmiModal.classList.remove('open');
    bmiModal.setAttribute('aria-hidden', 'true');
  }

  function selectGoal(goal) {
    selectedGoal = goal;
    fitnessGoalInput.value = goal;
    closeBmiModal();
    if (pendingAfterBmi) {
      pendingAfterBmi = false;
      showStep(4);
    }
  }

  document.querySelectorAll('[data-unit]').forEach((btn) => {
    btn.addEventListener('click', () => {
      heightUnit = btn.dataset.unit;
      document.querySelectorAll('[data-unit]').forEach((b) => b.classList.toggle('active', b === btn));
      document.getElementById('heightFtGroup').classList.toggle('hidden', heightUnit === 'cm');
      document.getElementById('heightCmGroup').classList.toggle('hidden', heightUnit === 'ft');
    });
  });

  document.querySelectorAll('[data-weight-unit]').forEach((btn) => {
    btn.addEventListener('click', () => {
      weightUnit = btn.dataset.weightUnit;
      const input = document.getElementById('weightInput');
      const currentKg = getWeightKg();
      document.querySelectorAll('[data-weight-unit]').forEach((b) => b.classList.toggle('active', b === btn));
      document.getElementById('weightLabel').textContent = weightUnit === 'kg' ? 'Weight (kg)' : 'Weight (lbs)';
      input.min = weightUnit === 'kg' ? 30 : 66;
      input.max = weightUnit === 'kg' ? 300 : 660;
      if (currentKg > 0) {
        input.value = weightUnit === 'kg' ? currentKg.toFixed(1) : (currentKg / 0.453592).toFixed(1);
      }
    });
  });

  document.getElementById('acceptAiGoal').addEventListener('click', () => {
    if (bmiData) selectGoal(bmiData.suggested_goal);
  });

  document.querySelectorAll('#manualGoals .ai-goal-btn').forEach((btn) => {
    btn.addEventListener('click', () => selectGoal(btn.dataset.goal));
  });

  bmiModal.querySelector('.ai-modal__backdrop').addEventListener('click', () => {
    if (fitnessGoalInput.value) closeBmiModal();
  });

  document.querySelectorAll('.option-card input[type="radio"]').forEach((input) => {
    input.addEventListener('change', () => {
      const grid = input.closest('.option-grid');
      if (grid) {
        grid.querySelectorAll('.option-card').forEach((c) => c.classList.remove('selected'));
        input.closest('.option-card').classList.add('selected');
      }
    });
  });

  prevBtn.addEventListener('click', () => {
    if (currentStep > 1) showStep(currentStep - 1);
  });

  nextBtn.addEventListener('click', async () => {
    if (!validateStep(currentStep)) {
      alert('Please complete this step before continuing.');
      return;
    }

    if (currentStep === 3) {
      try {
        const data = await fetchBmi();
        pendingAfterBmi = true;
        openBmiModal(data);
      } catch (e) {
        alert(e.message);
      }
      return;
    }

    if (currentStep < TOTAL_STEPS) {
      showStep(currentStep + 1);
      return;
    }

    await submitOnboarding();
  });

  const generatingStatus = document.getElementById('generatingStatus');
  const generatingSteps = document.querySelectorAll('#generatingSteps li');
  const generatingProgressBar = document.getElementById('generatingProgressBar');
  let generatingTimer = null;

  const loadingPhases = [
    { pct: 15, status: 'Analyzing your profile & goals', step: 0 },
    { pct: 40, status: 'Designing your weekly workouts', step: 1 },
    { pct: 70, status: 'Crafting nutrition & meal timing', step: 2 },
    { pct: 92, status: 'Almost ready — syncing your dashboard', step: 3 },
  ];

  function startGeneratingUI() {
    generatingOverlay.classList.add('open');
    generatingOverlay.setAttribute('aria-hidden', 'false');
    let phase = 0;
    generatingSteps.forEach((li, i) => {
      li.classList.toggle('is-active', i === 0);
      li.classList.toggle('is-done', false);
    });
    if (generatingProgressBar) generatingProgressBar.style.width = '8%';
    if (generatingStatus) generatingStatus.textContent = loadingPhases[0].status;

    generatingTimer = setInterval(() => {
      if (phase >= loadingPhases.length - 1) return;
      phase += 1;
      const p = loadingPhases[phase];
      if (generatingStatus) generatingStatus.textContent = p.status;
      if (generatingProgressBar) generatingProgressBar.style.width = p.pct + '%';
      generatingSteps.forEach((li, i) => {
        li.classList.toggle('is-active', i === p.step);
        li.classList.toggle('is-done', i < p.step);
      });
    }, 2200);
  }

  function stopGeneratingUI() {
    if (generatingTimer) {
      clearInterval(generatingTimer);
      generatingTimer = null;
    }
  }

  async function submitOnboarding() {
    const payload = {
      action: 'complete',
      gender: document.querySelector('input[name="gender"]:checked').value,
      height_cm: getHeightCm(),
      weight_kg: getWeightKg(),
      fitness_goal: fitnessGoalInput.value,
      body_type_goal: bodyTypeGoalInput.value,
      workout_environment: document.querySelector('input[name="workout_environment"]:checked').value,
      experience_level: document.querySelector('input[name="experience_level"]:checked').value,
    };

    startGeneratingUI();
    nextBtn.disabled = true;
    const started = Date.now();

    try {
      const res = await fetch('api/onboarding.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (!data.success) throw new Error(data.error || 'Failed to generate plan');

      const minLoad = 4500;
      const wait = Math.max(0, minLoad - (Date.now() - started));
      await new Promise((r) => setTimeout(r, wait));

      if (generatingProgressBar) generatingProgressBar.style.width = '100%';
      generatingSteps.forEach((li) => {
        li.classList.remove('is-active');
        li.classList.add('is-done');
      });
      if (generatingStatus) generatingStatus.textContent = 'Your plan is ready!';

      await new Promise((r) => setTimeout(r, 600));
      window.location.href = data.redirect || 'dashboard.php';
    } catch (e) {
      stopGeneratingUI();
      generatingOverlay.classList.remove('open');
      generatingOverlay.setAttribute('aria-hidden', 'true');
      nextBtn.disabled = false;
      alert(e.message);
    }
  }

  updateProgress();
})();
