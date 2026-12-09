-- Fictional sample content for two fictional events. General skin-care reminders, not medical advice.
INSERT INTO cards (deck, title, fact, image, status, origin, created_at) VALUES
('aurora', 'Protetor solar', 'Use FPS 30 ou mais todos os dias, mesmo com o céu nublado.', 'art/aurora-protetor.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('aurora', 'Reaplicação', 'Ao ar livre, reaplique o protetor a cada 2 horas e depois de nadar ou suar.', 'art/aurora-reaplicacao.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('aurora', 'Hidratação', 'Passe o hidratante com a pele ainda úmida, logo depois do banho.', 'art/aurora-hidratacao.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('aurora', 'Sono', 'Adultos precisam de 7 a 9 horas de sono por noite.', 'art/aurora-sono.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('aurora', 'Sombra', 'Entre 10h e 16h o sol é mais forte. Prefira a sombra.', 'art/aurora-sombra.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('aurora', 'Chapéu', 'Chapéu de aba larga protege o rosto, as orelhas e a nuca.', 'art/aurora-chapeu.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('aurora', 'Banho morno', 'Banhos mornos e rápidos ressecam menos a pele do que banhos quentes.', 'art/aurora-banho.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('aurora', 'Pintas', 'Pinta que muda de cor, forma ou tamanho pede uma consulta com dermatologista.', 'art/aurora-pintas.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('pixel', 'Joystick', 'Arcade livre: 20 máquinas de estúdios independentes no Galpão A.', 'art/pixel-joystick.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('pixel', 'Coração', 'Game jam relâmpago: 3 horas para criar um jogo. Sábado, 10h.', 'art/pixel-coracao.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('pixel', 'Ficha', 'Cada demo jogada vale uma ficha para o sorteio das 19h.', 'art/pixel-ficha.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('pixel', 'Cartucho', 'Feira de troca de cartuchos e jogos usados no Galpão B.', 'art/pixel-cartucho.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('pixel', 'Nave', 'Campeonato de jogos de nave: eliminatórias no domingo, 14h.', 'art/pixel-nave.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('pixel', 'Gosma', 'Oficina de pixel art para iniciantes: sábado, 16h.', 'art/pixel-gosma.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('pixel', 'Chave', 'Demos inéditas são liberadas a cada hora cheia no Palco Central.', 'art/pixel-chave.svg', 'aprovada', 'manual', '2027-01-01 09:00:00'),
('pixel', 'Troféu', 'O melhor resultado do dia leva o troféu Pixel de Ouro.', 'art/pixel-trofeu.svg', 'aprovada', 'manual', '2027-01-01 09:00:00');

INSERT INTO quiz_questions (deck, question, options, answer_index, status, origin, created_at) VALUES
('aurora', 'Ao ar livre, de quanto em quanto tempo o protetor deve ser reaplicado?', '["A cada 2 horas","Uma vez por dia","Só depois do almoço"]', 0, 'aprovada', 'manual', '2027-01-01 09:00:00'),
('pixel', 'Onde fica o arcade livre?', '["No Galpão A","No Galpão B","No Palco Central"]', 0, 'aprovada', 'manual', '2027-01-01 09:00:00');
