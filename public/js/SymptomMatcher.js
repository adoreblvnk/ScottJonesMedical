import { h, Component } from 'preact';
import htm from 'htm';

const html = htm.bind(h);

export default class SymptomMatcher extends Component {
    constructor() {
        super();
        this.state = {
            symptoms: '',
            loading: false,
            result: null,
            error: null
        };
    }

    async analyze() {
        if (!this.state.symptoms.trim()) return;
        
        this.setState({ loading: true, error: null, result: null });
        
        try {
            const response = await fetch('/api/match-symptoms', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ symptoms: this.state.symptoms })
            });
            
            const data = await response.json();
            
            if (data.error) {
                this.setState({ error: data.error, loading: false });
            } else {
                this.setState({ result: data, loading: false });
            }
        } catch (err) {
            this.setState({ error: 'A network error occurred.', loading: false });
        }
    }

    render() {
        const { symptoms, loading, result, error } = this.state;

        return html`
            <div class="border-brutal shadow-brutal bg-white p-5 max-w-3xl mx-auto">
                <h2 class="font-display mb-4">Describe Your Symptoms</h2>
                <div class="mb-4">
                    <label for="symptoms" class="form-label font-display text-uppercase">What are you experiencing?</label>
                    <textarea 
                        id="symptoms"
                        class="form-control form-control-brutal w-100" 
                        rows="4" 
                        placeholder="e.g., I've been having severe headaches and blurred vision for the past three days..."
                        value=${symptoms}
                        onInput=${e => this.setState({ symptoms: e.target.value })}
                        disabled=${loading}
                    ></textarea>
                </div>
                
                <button 
                    class="btn-brutal btn-brutal-primary w-100 fs-5 py-3" 
                    onClick=${() => this.analyze()}
                    disabled=${loading || !symptoms.trim()}
                >
                    ${loading ? 'Analyzing...' : 'Find Specialist'}
                </button>

                ${error && html`
                    <div class="mt-4 p-3 bg-danger text-white border-brutal font-body fs-5">
                        <strong>Error:</strong> ${error}
                    </div>
                `}

                ${result && html`
                    <div class="mt-5 border-top-brutal pt-4">
                        <h3 class="font-display text-accent mb-2">Recommended Specialty: ${result.specialty}</h3>
                        <p class="font-body fs-4 mb-4">${result.explanation}</p>
                        <a href="/directory?specialty=${encodeURIComponent(result.specialty)}" class="btn-brutal">Browse ${result.specialty} Specialists</a>
                        
                        ${result.stats && html`
                            <div class="mt-4 border-top-brutal pt-3">
                                <h4 class="font-display">Analysis Stats</h4>
                                <ul class="font-body">
                                    <li>Prompt Tokens: ${result.stats.prompt_tokens}</li>
                                    <li>Response Tokens: ${result.stats.candidates_tokens}</li>
                                    <li>Total Tokens: ${result.stats.total_tokens}</li>
                                </ul>
                            </div>
                        `}

                        <p class="font-body mt-3 mb-0">AI analysis powered by <strong>Google's Gemini 3 Flash</strong>.</p>
                    </div>
                `}
            </div>
        `;
    }
}
