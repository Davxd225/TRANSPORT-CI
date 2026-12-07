import { useNavigate } from 'react-router-dom';

export default function OnboardingStart() {
  const navigate = useNavigate();

  const handleCreateCompany = () => {
    navigate('/onboarding/setup');
  };

  return (
    <div className="min-h-screen bg-[#F8FAFC] flex flex-col items-center justify-center p-4 sm:p-6 antialiased font-sans">
      <div className="w-full max-w-[820px]">
        {/* Main Title & Subtitle */}
        <div className="mb-7 sm:mb-8 text-left">
          <img src="/transportci-logo.svg" alt="Transport CI" className="mb-4 h-[72px] w-[170px] object-contain object-left" />
          <h1 className="text-[30px] sm:text-[34px] font-bold text-slate-900 tracking-[-0.02em] leading-tight mb-2">
            Bienvenue sur TransportCI
          </h1>
          <p className="text-slate-500 text-[15px] font-normal">
            Créez votre compagnie. Les invitations d’équipe se font via le lien sécurisé reçu par e-mail.
          </p>
        </div>

        <div className="grid grid-cols-1 gap-5 sm:gap-6">
          {/* Card 1 : Créer une compagnie */}
          <div className="bg-white rounded-2xl p-7 sm:p-9 border border-slate-100 shadow-[0_4px_25px_rgba(0,0,0,0.03)] flex flex-col justify-between hover:shadow-[0_8px_30px_rgba(0,0,0,0.05)] transition-all">
            <div>
              {/* Custom Building Icon matching the screenshot */}
              <div className="w-8 h-9 mb-6 text-[#2563EB] flex items-center">
                <svg
                  width="26"
                  height="30"
                  viewBox="0 0 24 28"
                  fill="none"
                  stroke="#2563EB"
                  strokeWidth="1.75"
                  strokeLinecap="round"
                  strokeLinejoin="round"
                >
                  <rect x="3" y="2" width="18" height="24" rx="4" />
                  <circle cx="8" cy="8" r="0.9" fill="#2563EB" />
                  <circle cx="12" cy="8" r="0.9" fill="#2563EB" />
                  <circle cx="16" cy="8" r="0.9" fill="#2563EB" />
                  <circle cx="8" cy="13" r="0.9" fill="#2563EB" />
                  <circle cx="12" cy="13" r="0.9" fill="#2563EB" />
                  <circle cx="16" cy="13" r="0.9" fill="#2563EB" />
                  <path d="M9 26v-5.5a1.5 1.5 0 0 1 1.5-1.5h3a1.5 1.5 0 0 1 1.5 1.5V26" />
                </svg>
              </div>

              {/* Title */}
              <h2 className="text-[21px] sm:text-[22px] font-bold text-slate-900 tracking-[-0.015em] mb-2">
                Créer une compagnie
              </h2>

              {/* Description */}
              <p className="text-slate-500 text-[14px] leading-relaxed mb-6">
                Configurez vos villes, gares et votre équipe.
              </p>
            </div>

            {/* Commencer Button */}
            <div>
              <button
                type="button"
                onClick={handleCreateCompany}
                className="bg-[#2563EB] hover:bg-[#1D4ED8] active:scale-[0.98] text-white text-[15px] font-medium px-6 py-2.5 rounded-lg shadow-sm transition inline-flex items-center justify-center cursor-pointer"
              >
                Commencer
              </button>
            </div>
          </div>

        </div>
      </div>
    </div>
  );
}
