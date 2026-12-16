const stateUrl = document.body.dataset.stateUrl;
const initialStateElement = document.getElementById('initial-raffle-state');
const employeeCarousel = document.querySelector('[data-carousel="employee"]');
const numberCarousel = document.querySelector('[data-carousel="number"]');
const stageStatus = document.getElementById('stage-status');
const raffleTypeLabel = document.getElementById('raffle-type-label');
const fullscreenToggle = document.getElementById('fullscreen-toggle');
const fullscreenLabel = document.getElementById('fullscreen-label');
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

let currentState = JSON.parse(initialStateElement.textContent);
let employeePool = currentState.availableEmployees || [];
let numberCeiling = Number(currentState.numberCeiling || 0);
let animationVersion = 0;
let pollingStopped = false;

function unique(items) {
    return [...new Set(items.filter(item => item !== null && item !== undefined && String(item) !== ''))];
}

function renderCarousel(carousel, values, centerIndex) {
    const cards = [...carousel.querySelectorAll('.carousel-card')];
    if (!values.length) {
        values = ['—'];
    }

    cards.forEach(card => {
        const offset = Number(card.dataset.offset);
        const index = ((centerIndex + offset) % values.length + values.length) % values.length;
        const distance = Math.abs(offset);
        const scale = 1 - distance * .12;
        const verticalOffset = offset * 78;

        card.textContent = values[index];
        card.style.transform = `translate3d(-50%, calc(-50% + ${verticalOffset}px), 0) rotateX(${offset * -8}deg) scale(${scale})`;
        card.style.opacity = [1, .7, .36][distance] || .2;
        card.style.filter = distance ? `blur(${distance * .4}px)` : 'none';
        card.style.zIndex = String(5 - distance);
        card.setAttribute('aria-hidden', offset === 0 ? 'false' : 'true');
        card.classList.toggle('is-current', offset === 0);
    });
}

function showStaticState(state) {
    if (state.employeeName) {
        const names = unique([...employeePool, state.employeeName]);
        renderCarousel(employeeCarousel, names, names.indexOf(state.employeeName));
    } else {
        renderCarousel(employeeCarousel, ['Waiting for employee selection'], 0);
    }

    if (state.number) {
        const numbers = numberPool(state.number);
        renderCarousel(numberCarousel, numbers, numbers.indexOf(`#${state.number}`));
    } else {
        renderCarousel(numberCarousel, ['—'], 0);
    }
}

function numberPool(finalNumber) {
    const count = Math.max(1, Math.min(numberCeiling, 24));
    return unique([
        ...Array.from({ length: count }, (_, index) => `#${index + 1}`),
        `#${finalNumber}`,
    ]);
}

function spinCarousel(carousel, values, result, version, duration = 2600) {
    if (reducedMotion) {
        duration = 120;
    }

    const pool = unique([...values, result]);
    const finalIndex = pool.indexOf(result);

    return new Promise(resolve => {
        let index = Math.floor(Math.random() * pool.length);
        const start = performance.now();

        function tick(now) {
            if (version !== animationVersion) {
                resolve();
                return;
            }

            const progress = Math.min(1, (now - start) / duration);
            if (progress >= 1) {
                renderCarousel(carousel, pool, finalIndex);
                resolve();
                return;
            }

            const maxStep = Math.max(1, Math.min(4, pool.length));
            index = (index + 1 + Math.floor(Math.random() * maxStep)) % pool.length;
            renderCarousel(carousel, pool, index);
            setTimeout(() => requestAnimationFrame(tick), 55 + Math.pow(progress, 3) * 270);
        }

        renderCarousel(carousel, pool, index);
        requestAnimationFrame(tick);
    });
}

async function playEmployeeSelection(state, includeNumber, candidates = employeePool) {
    const version = ++animationVersion;
    const target = state.employeeName || 'Employee selected';
    const pool = unique([...candidates, target]);

    stageStatus.textContent = 'Selecting employee…';
    renderCarousel(numberCarousel, ['—'], 0);
    await spinCarousel(employeeCarousel, pool, target, version);
    if (version !== animationVersion) return;

    if (includeNumber && state.number) {
        await playNumberSelection(state, version);
        return;
    }

    stageStatus.textContent = 'Employee selected · Waiting for raffle number';
}

async function playNumberSelection(state, existingVersion = null) {
    const version = existingVersion ?? ++animationVersion;
    const target = `#${state.number}`;
    stageStatus.textContent = 'Selecting raffle number…';
    await spinCarousel(numberCarousel, numberPool(state.number), target, version, 2200);
    if (version !== animationVersion) return;
    stageStatus.textContent = `Raffle number ${state.number} selected`;
}

async function handleState(nextState) {
    const previousId = currentState.winnerId === null ? 0 : Number(currentState.winnerId);
    const nextId = nextState.winnerId === null ? 0 : Number(nextState.winnerId);
    const previousNumber = currentState.number;
    const previousEmployeePool = employeePool;
    currentState = nextState;
    employeePool = nextState.availableEmployees || employeePool;
    numberCeiling = Number(nextState.numberCeiling || numberCeiling);
    raffleTypeLabel.textContent = nextState.raffleLabel || nextState.activeRaffleLabel || 'Raffle';

    if (nextId > previousId) {
        if (nextState.employeeName) {
            await playEmployeeSelection(nextState, Boolean(nextState.number), previousEmployeePool);
        } else {
            showStaticState(nextState);
        }
        return;
    }

    if (nextId < previousId) {
        animationVersion++;
        showStaticState(nextState);
        stageStatus.textContent = nextState.employeeName ? 'Latest draw' : 'Waiting for staff to start the draw';
        return;
    }

    if (nextId && nextState.number && !previousNumber) {
        showStaticState({ ...nextState, number: null });
        await playNumberSelection(nextState);
        return;
    }

    showStaticState(nextState);
    if (nextState.pending && nextState.employeeName) {
        stageStatus.textContent = 'Employee selected · Waiting for raffle number';
    } else if (nextState.number) {
        stageStatus.textContent = `Raffle number ${nextState.number} selected`;
    } else {
        stageStatus.textContent = 'Waiting for staff to start the draw';
    }
}

showStaticState(currentState);
if (currentState.pending) {
    stageStatus.textContent = 'Employee selected · Waiting for raffle number';
} else if (currentState.number) {
    stageStatus.textContent = `Raffle number ${currentState.number} selected`;
} else {
    stageStatus.textContent = 'Waiting for staff to start the draw';
}

async function pollState() {
    try {
        const response = await fetch(stateUrl, {
            headers: { Accept: 'application/json' },
            cache: 'no-store',
        });

        if (response.redirected) {
            stageStatus.textContent = 'Your session expired. Sign in again, then reload the Raffle Stage.';
            pollingStopped = true;
            return;
        }

        if (response.status === 403) {
            stageStatus.textContent = 'Raffle updates are blocked by the server. Please contact the administrator.';
            pollingStopped = true;
            console.error('Raffle state request was forbidden by the server.');
            return;
        }

        if (!response.ok) {
            throw new Error(`Raffle state request failed (${response.status}).`);
        }
        await handleState(await response.json());
    } catch (error) {
        stageStatus.textContent = 'Connection lost. Reconnecting to raffle controls…';
        console.error(error);
    } finally {
        if (!pollingStopped) {
            setTimeout(pollState, 2000);
        }
    }
}

setTimeout(pollState, 2000);

function updateFullscreenLabel() {
    const isFullscreen = Boolean(document.fullscreenElement);
    fullscreenLabel.textContent = isFullscreen ? 'Exit fullscreen' : 'Enter fullscreen';
    fullscreenToggle.setAttribute('aria-label', fullscreenLabel.textContent);
}

fullscreenToggle.addEventListener('click', async () => {
    try {
        if (document.fullscreenElement) {
            await document.exitFullscreen();
        } else {
            await document.documentElement.requestFullscreen();
        }
    } catch (error) {
        stageStatus.textContent = 'Fullscreen is unavailable in this browser.';
        console.error(error);
    }
});

document.addEventListener('fullscreenchange', updateFullscreenLabel);
updateFullscreenLabel();
