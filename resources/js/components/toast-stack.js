// Toast notifications. Fed by the Livewire `global-toast` browser event
// (see app/Livewire/Concerns/HandlesServiceResponse.php) and by session
// flashes passed in from the layout.
const DURATION_MS = 5000;
const TYPES = ['success', 'error', 'warning', 'info'];

export default (initial = []) => ({
    toasts: [],
    nextId: 1,

    init() {
        initial.forEach((toast) => this.add(toast));
    },

    add({message, type = 'info'} = {}) {
        if (!message) return;

        const id = this.nextId++;
        this.toasts.push({id, message, type: TYPES.includes(type) ? type : 'info'});
        setTimeout(() => this.remove(id), DURATION_MS);
    },

    remove(id) {
        this.toasts = this.toasts.filter((toast) => toast.id !== id);
    },
});
